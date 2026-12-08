<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Category;
use App\Models\Collection;
use App\Support\ImageUploadHints;
use App\Support\ImageUploadPresets;
use App\Support\SectionCatalog;
use App\Support\SiteLinks;
use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Builds real form fields for a section type from the SectionCatalog.
 */
class SectionFields
{
    /**
     * @return list<Component|Field>
     */
    public static function forType(?string $type): array
    {
        $definition = SectionCatalog::type($type);

        if (! $definition) {
            return [
                Placeholder::make('unknown_type')
                    ->hiddenLabel()
                    ->content('The site does not read this section, so it has no effect. Pick a section type above, or delete it.'),
            ];
        }

        return [
            Placeholder::make('type_help')->hiddenLabel()->content($definition['description']),
            ...self::fields($definition['fields']),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return list<Component|Field>
     */
    public static function fields(array $fields): array
    {
        return collect($fields)
            ->reject(fn (array $field): bool => $field['legacy'] ?? false)
            ->map(function (array $field) use ($fields) {
                $component = self::field($field, $fields);

                if (isset($field['requires_rows'])) {
                    [$list, $minimum] = $field['requires_rows'];
                    $component->visible(fn (Get $get): bool => count(array_filter((array) $get($list), fn ($row): bool => filled($row['image'] ?? null))) >= $minimum);
                }

                if (isset($field['requires_toggle'])) {
                    $component->visible(fn (Get $get): bool => (bool) $get($field['requires_toggle']));
                }

                if (isset($field['requires_value'])) {
                    [$targetField, $expectedValue] = $field['requires_value'];
                    $component->visible(fn (Get $get): bool => $get($targetField) === $expectedValue);
                }

                return $component;
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  list<array<string, mixed>>  $siblingFields
     */
    protected static function field(array $field, array $siblingFields = []): Component|Field
    {
        $name = $field['name'];
        $label = $field['label'];
        $help = $field['help'] ?? null;

        if ($field['bilingual'] ?? false) {
            $make = fn (string $statePath, string $suffix) => ($field['kind'] === 'textarea'
                ? Textarea::make($statePath)->rows(3)
                : TextInput::make($statePath))
                ->label($label.' '.$suffix);

            return Grid::make(2)->schema([
                $make($name, '(English)')->helperText($help),
                $make($name.'_bn', '(Bangla)')->helperText('Leave empty to show the English text.'),
            ])->columnSpanFull();
        }

        $isDependentController = collect($siblingFields)->contains(
            fn (array $other): bool => ($other['requires_value'][0] ?? null) === $name
        );

        return match ($field['kind']) {
            'textarea' => Textarea::make($name)->label($label)->rows(3)->helperText($help),
            'image' => self::imageField($name, $label, $help, $field['preset'] ?? null),
            'link' => TextInput::make($name)
                ->label($label)
                ->placeholder('/collections/festive-edit or /products/...')
                ->datalist(fn (): array => self::cachedLinkUrls())
                ->helperText($help),
            'toggle' => Toggle::make($name)->label($label)->helperText($help),
            'number' => TextInput::make($name)->label($label)->numeric()->helperText($help),
            'select' => Select::make($name)
                ->label($label)
                ->options($field['options'] ?? [])
                ->live($isDependentController)
                ->helperText($help),
            'entity_select' => Select::make($name)
                ->label($label)
                ->options(fn (): array => match ($field['entity'] ?? null) {
                    'category' => Category::query()->orderBy('name')->pluck('name', 'slug')->all(),
                    'collection' => Collection::query()->orderBy('name')->pluck('name', 'slug')->all(),
                    default => [],
                })
                ->searchable()
                ->helperText($help),
            'list' => Repeater::make($name)
                ->label($label)
                ->schema(self::fields($field['fields'] ?? []))
                ->itemLabel(fn (array $state): ?string => $state['q'] ?? $state['heading'] ?? $state['title'] ?? $state['badge'] ?? $state['alt'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithButtons()
                ->defaultItems(0)
                ->columnSpanFull(),
            default => TextInput::make($name)->label($label)->helperText($help),
        };
    }

    /**
     * Memoize site link URLs per request so repeated link fields do not re-query the database.
     *
     * @return list<string>
     */
    protected static function cachedLinkUrls(): array
    {
        $request = request();
        $cached = $request->attributes->get('_latafa_site_link_urls');

        if (is_array($cached)) {
            return $cached;
        }

        $urls = array_keys(SiteLinks::options());
        $request->attributes->set('_latafa_site_link_urls', $urls);

        return $urls;
    }

    /**
     * Uploads go to the media disk; existing bundled paths such as /images/... are kept and previewed as-is.
     */
    public static function imageField(string $name, string $label, ?string $help = null, ?string $preset = null): FileUpload
    {
        $upload = FileUpload::make($name)
            ->label($label)
            ->directory('pages')
            ->maxSize(4096)
            ->fetchFileInformation(false)
            ->getUploadedFileUsing(static function (BaseFileUpload $component, string $file, string|array|null $storedFileNames): ?array {
                if (str_starts_with($file, '/') || str_starts_with($file, 'http')) {
                    return ['name' => basename($file), 'size' => 0, 'type' => null, 'url' => $file];
                }

                return $component->getUploadedFile($file, $storedFileNames);
            });

        return match ($preset) {
            'dual_split' => ImageUploadPresets::dualSplit($upload, $help),
            'wide_banner' => ImageUploadPresets::wideBanner($upload, $help),
            'editorial_portrait' => ImageUploadPresets::editorialPortrait($upload, $help),
            'square' => ImageUploadPresets::square($upload, $help ?: 'Square image, e.g. 600×600 px (1:1).'),
            default => ImageUploadPresets::pageContent($upload, $help ?: ImageUploadHints::pageContent()),
        };
    }

    /**
     * Collapsed JSON editor that never overwrites content unless the JSON passes the check.
     */
    public static function jsonPanel(): Section
    {
        return Section::make('Advanced: JSON')
            ->description('Paste JSON prepared by you or an AI. Nothing changes until you press "Apply JSON" and it passes the check.')
            ->collapsed()
            ->compact()
            ->schema([
                Textarea::make('json_draft')
                    ->hiddenLabel()
                    ->rows(10)
                    ->dehydrated(false)
                    ->extraInputAttributes(['class' => 'font-mono text-xs', 'spellcheck' => 'false']),
                Actions::make([
                    Action::make('insertExample')
                        ->label('Insert example')
                        ->icon('heroicon-o-light-bulb')
                        ->color('gray')
                        ->action(function (Get $get, Set $set): void {
                            $definition = SectionCatalog::type($get('type'));
                            $set('json_draft', $definition ? self::encode($definition['example']) : '{}');
                        }),
                    Action::make('showCurrent')
                        ->label('Show current content')
                        ->icon('heroicon-o-code-bracket')
                        ->color('gray')
                        ->action(fn (Get $get, Set $set) => $set('json_draft', self::encode(self::plainContent($get('content'))))),
                    Action::make('validateJson')
                        ->label('Validate')
                        ->icon('heroicon-o-check-badge')
                        ->color('gray')
                        ->action(fn (Get $get) => self::check((string) $get('type'), (string) $get('json_draft'))),
                    Action::make('applyJson')
                        ->label('Apply JSON')
                        ->icon('heroicon-o-arrow-down-on-square')
                        ->action(function (Get $get, Set $set): void {
                            $data = self::check((string) $get('type'), (string) $get('json_draft'));
                            if ($data !== null) {
                                $set('content', $data);
                                Notification::make()->title('JSON applied')->body('Review the fields, then save the page.')->success()->send();
                            }
                        }),
                ]),
            ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function check(string $type, string $json): ?array
    {
        $parsed = SectionCatalog::parseJson($json);
        $problems = $parsed['error'] ? [$parsed['error']] : SectionCatalog::validate($type, $parsed['data'] ?? []);

        if ($problems !== []) {
            Notification::make()
                ->title('JSON not applied')
                ->body(implode("\n", array_slice($problems, 0, 5)))
                ->danger()
                ->persistent()
                ->send();

            return null;
        }

        Notification::make()->title('JSON is valid')->success()->send();

        return $parsed['data'];
    }

    /**
     * Form state keys repeater rows and uploads by uuid; turn it back into the plain JSON the site stores.
     *
     * @return array<string, mixed>
     */
    public static function plainContent(mixed $content): array
    {
        $plain = self::plainValue($content);

        return is_array($plain) && ! array_is_list($plain) ? $plain : [];
    }

    protected static function plainValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $isFieldMap = $value !== [] && collect(array_keys($value))->every(fn (int|string $key): bool => is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key) === 1);

        if ($isFieldMap) {
            return collect($value)
                ->map(fn (mixed $item): mixed => self::plainValue($item))
                ->filter(fn (mixed $item): bool => $item !== null && $item !== '' && $item !== [])
                ->all();
        }

        $rows = array_values(array_map(fn (mixed $item): mixed => self::plainValue($item), $value));

        if (count($rows) === 1 && is_string($rows[0])) {
            return $rows[0];
        }

        return $rows;
    }

    public static function encode(array $data): string
    {
        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

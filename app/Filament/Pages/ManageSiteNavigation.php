<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\SiteLinks;
use App\Support\SiteNavigation;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class ManageSiteNavigation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static ?string $navigationLabel = 'Footer and menus';

    protected static ?string $title = 'Footer and menus';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'content/footer-and-menus';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageContent() || StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $this->form->fill([
            'header' => SiteNavigation::header(),
            ...SiteNavigation::footer(),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Header menu')
                ->description('Links under "Explore" in the site menu. Account / Sign in is always added after them.')
                ->schema([
                    self::linksRepeater('header')->addActionLabel('Add header link'),
                ]),
            Section::make('Footer columns')
                ->description('Drag to reorder. Switch a column off to hide it without losing its links. Contact lines show under the last visible column.')
                ->schema([
                    Toggle::make('show_collections')
                        ->label('Show the collections column')
                        ->helperText('Lists your categories automatically.')
                        ->live(),
                    TextInput::make('collections_title')
                        ->label('Collections title')
                        ->visible(fn (Get $get): bool => (bool) $get('show_collections')),
                    TextInput::make('collections_title_bn')
                        ->label('Collections title (বাংলা)')
                        ->visible(fn (Get $get): bool => (bool) $get('show_collections')),
                    Repeater::make('columns')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('title')->required()->maxLength(60),
                            TextInput::make('title_bn')->label('Title (বাংলা)')->maxLength(60),
                            Toggle::make('visible')->default(true)->inline(false),
                            self::linksRepeater('links')->columnSpanFull()->addActionLabel('Add link'),
                        ])
                        ->columns(3)
                        ->reorderableWithDragAndDrop()
                        ->collapsible()
                        ->itemLabel(fn (array $state): string => ($state['title'] ?? 'Column').(($state['visible'] ?? true) ? '' : ' (hidden)'))
                        ->addActionLabel('Add column')
                        ->columnSpanFull(),
                ])
                ->columns(3),
            Section::make('Contact block')
                ->description('Phone, WhatsApp, email, hours and social links come from General settings.')
                ->schema([
                    Toggle::make('contact.show_phone')->label('Phone'),
                    Toggle::make('contact.show_whatsapp')->label('WhatsApp'),
                    Toggle::make('contact.show_email')->label('Email'),
                    Toggle::make('contact.show_wholesale_email')->label('Wholesale email')->live(),
                    Toggle::make('contact.show_hours')->label('Opening hours'),
                    Toggle::make('contact.show_social')->label('Social links'),
                    TextInput::make('contact.wholesale_email')
                        ->label('Wholesale email address')
                        ->email()
                        ->visible(fn (Get $get): bool => (bool) $get('contact.show_wholesale_email'))
                        ->columnSpanFull(),
                ])
                ->columns(3),
            Section::make('Footer text')
                ->schema([
                    Textarea::make('tagline')->rows(2),
                    Textarea::make('tagline_bn')->label('Tagline (বাংলা)')->rows(2),
                    TextInput::make('copyright'),
                    TextInput::make('copyright_bn')->label('Copyright (বাংলা)'),
                    Placeholder::make('bangla_hint')
                        ->hiddenLabel()
                        ->content('Leave a বাংলা field empty to show the English text on the Bangla site.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function linksRepeater(string $name): Repeater
    {
        return Repeater::make($name)
            ->hiddenLabel()
            ->schema([
                TextInput::make('label')->required()->maxLength(60),
                TextInput::make('label_bn')->label('Label (বাংলা)')->maxLength(60),
                TextInput::make('url')
                    ->label('Link')
                    ->required()
                    ->datalist(fn (): array => array_keys(SiteLinks::options()))
                    ->helperText('Pick a page or type a full URL.')
                    ->rule('regex:/^(\/|https?:\/\/|mailto:|tel:)/'),
            ])
            ->columns(3)
            ->reorderableWithDragAndDrop()
            ->defaultItems(0);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::setValue(SiteNavigation::SETTING_GROUP, 'header', array_values($data['header'] ?? []));
        Setting::setValue(SiteNavigation::SETTING_GROUP, 'footer', [
            'tagline' => (string) ($data['tagline'] ?? ''),
            'tagline_bn' => $data['tagline_bn'] ?? null,
            'copyright' => (string) ($data['copyright'] ?? ''),
            'copyright_bn' => $data['copyright_bn'] ?? null,
            'show_collections' => (bool) ($data['show_collections'] ?? false),
            'collections_title' => (string) ($data['collections_title'] ?? 'Collections'),
            'collections_title_bn' => $data['collections_title_bn'] ?? null,
            'columns' => collect($data['columns'] ?? [])
                ->map(fn (array $column): array => [...$column, 'visible' => (bool) ($column['visible'] ?? true), 'links' => array_values($column['links'] ?? [])])
                ->values()
                ->all(),
            'contact' => [
                ...collect(['show_phone', 'show_whatsapp', 'show_email', 'show_wholesale_email', 'show_hours', 'show_social'])
                    ->mapWithKeys(fn (string $key): array => [$key => (bool) ($data['contact'][$key] ?? false)])
                    ->all(),
                'wholesale_email' => $data['contact']['wholesale_email'] ?? SiteNavigation::footer()['contact']['wholesale_email'],
            ],
        ]);

        Notification::make()->title('Footer and menus saved')->success()->send();
    }
}

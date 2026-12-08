<?php

namespace App\Filament\Resources\Pages\RelationManagers;

use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Filament\Resources\Pages\Schemas\SectionFields;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\HeroSlides;
use App\Support\SectionCatalog;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static ?string $title = 'Sections';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(3)->schema([
                    Select::make('type')
                        ->label('Section type')
                        ->options(function (): array {
                            /** @var Page $owner */
                            $owner = $this->getOwnerRecord();

                            return SectionCatalog::typeOptions($owner->slug);
                        })
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state && ! SectionCatalog::isBlock($state)) {
                                $set('key', $state);
                            }
                        })
                        ->columnSpan(2),
                    Toggle::make('is_visible')
                        ->label('Show on site')
                        ->default(true)
                        ->inline(false),
                ]),
                Hidden::make('key'),
                Group::make(fn (Get $get): array => SectionFields::forType($get('type')))
                    ->statePath('content')
                    ->key(fn (Get $get): string => 'content-'.($get('type') ?? 'none')),
                SectionFields::jsonPanel(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('key')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->width('3rem'),
                TextColumn::make('type')
                    ->label('Section type')
                    ->formatStateUsing(fn (?string $state, PageSection $record): string => SectionCatalog::type($state)['label'] ?? ('Unknown · '.$record->key))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('summary')
                    ->label('Title / Preview')
                    ->state(fn (PageSection $record): string => self::summarize($record))
                    ->wrap(),
                ToggleColumn::make('is_visible')
                    ->label('Show on site'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add section')
                    ->modalWidth('5xl')
                    ->mutateDataUsing(function (array $data): array {
                        $data = PageForm::prepareSection($data);
                        $data['sort_order'] = ((int) $this->getOwnerRecord()->sections()->max('sort_order')) + 1;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('5xl')
                    ->mutateRecordDataUsing(fn (array $data): array => ($data['key'] ?? null) === 'hero'
                        ? [...$data, 'content' => HeroSlides::normalise($data['content'] ?? [])]
                        : $data)
                    ->mutateDataUsing(fn (array $data): array => PageForm::prepareSection($data)),
                ReplicateAction::make()
                    ->label('Duplicate')
                    ->hidden(fn (PageSection $record): bool => ! SectionCatalog::isBlock((string) $record->type))
                    ->beforeReplicaSaved(function (PageSection $replica): void {
                        $replica->key = SectionCatalog::keyFor((string) $replica->type);
                        $replica->sort_order = ((int) $this->getOwnerRecord()->sections()->max('sort_order')) + 1;
                    }),
                DeleteAction::make(),
            ]);
    }

    private static function summarize(PageSection $record): string
    {
        $content = is_array($record->content) ? $record->content : [];
        $parts = array_filter([
            $content['badge'] ?? null,
            $content['title'] ?? null,
        ]);

        if ($parts !== []) {
            return implode(' · ', $parts);
        }

        if (is_array($content['cards'] ?? null)) {
            $titles = collect($content['cards'])->pluck('title')->filter()->implode(' / ');
            if ($titles !== '') {
                return $titles;
            }
        }

        if (is_array($content['items'] ?? null)) {
            $titles = collect($content['items'])->pluck('title')->filter()->take(3)->implode(' / ');
            if ($titles !== '') {
                return $titles;
            }
        }

        return '—';
    }
}

<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\Support\StockActions;
use App\Models\ActivityLog;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('cover_preview')
                    ->label('Cover')
                    ->square()
                    ->height(56)
                    ->checkFileExistence(false)
                    ->getStateUsing(fn (Product $record): ?string => ($cover = $record->coverUrl()) ? url($cover) : null),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('sku')->label('SKU')->searchable()->toggleable(),
                TextColumn::make('category.name')->sortable()->searchable(),
                TextColumn::make('fabricType.name')
                    ->label('Fabric')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cost_bdt')
                    ->label('Cost')
                    ->money('BDT', divideBy: 1)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('profit_margin_percent')
                    ->label('Margin %')
                    ->suffix('%')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('price_bdt')->label('Selling')->money('BDT', divideBy: 1)->sortable(),
                TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->badge()
                    ->formatStateUsing(function (Product $record): string {
                        if (! $record->track_inventory) {
                            return 'Not tracked';
                        }

                        if ($record->stock_qty <= 0 || ! $record->in_stock) {
                            return 'Out ('.$record->stock_qty.')';
                        }

                        if ($record->isLowStock()) {
                            return 'Low ('.$record->stock_qty.')';
                        }

                        return (string) $record->stock_qty;
                    })
                    ->color(function (Product $record): string {
                        if (! $record->track_inventory) {
                            return 'gray';
                        }

                        if ($record->stock_qty <= 0 || ! $record->in_stock) {
                            return 'danger';
                        }

                        return $record->isLowStock() ? 'warning' : 'success';
                    })
                    ->sortable(),
                IconColumn::make('catalog_pdf')
                    ->label('PDF')
                    ->boolean()
                    ->getStateUsing(fn (Product $record) => filled($record->catalog_pdf))
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'upcoming' => 'warning',
                        'draft' => 'gray',
                        'archived' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('expected_at')
                    ->label('Expected')
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('is_featured')->boolean()->toggleable(),
                IconColumn::make('is_bestseller')->boolean()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_new')->boolean()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'upcoming' => 'Upcoming',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ])
                    ->multiple(),
                SelectFilter::make('category')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->multiple(),
                SelectFilter::make('stock')
                    ->label('Stock')
                    ->options([
                        'in_stock' => 'In stock',
                        'low_stock' => 'Low stock',
                        'out_of_stock' => 'Out of stock',
                        'not_tracked' => 'Inventory not tracked',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'out_of_stock' => $query
                                ->where('track_inventory', true)
                                ->where(function (Builder $inner): void {
                                    $inner->where('stock_qty', '<=', 0)
                                        ->orWhere('in_stock', false);
                                }),
                            'low_stock' => $query
                                ->where('track_inventory', true)
                                ->where('stock_qty', '>', 0)
                                ->where('in_stock', true)
                                ->whereRaw('stock_qty <= COALESCE(low_stock_threshold, 5)'),
                            'in_stock' => $query->where(function (Builder $inner): void {
                                $inner->where('track_inventory', false)
                                    ->orWhere(function (Builder $tracked): void {
                                        $tracked->where('track_inventory', true)
                                            ->where('stock_qty', '>', 0)
                                            ->where('in_stock', true)
                                            ->whereRaw('stock_qty > COALESCE(low_stock_threshold, 5)');
                                    });
                            }),
                            'not_tracked' => $query->where('track_inventory', false),
                            default => $query,
                        };
                    }),
                SelectFilter::make('fabricType')
                    ->label('Fabric')
                    ->relationship('fabricType', 'name')
                    ->searchable()
                    ->preload()
                    ->multiple(),
                SelectFilter::make('tags')
                    ->label('Tags')
                    ->relationship('tags', 'name')
                    ->searchable()
                    ->preload()
                    ->multiple(),
                SelectFilter::make('collections')
                    ->label('Collection / Edit')
                    ->relationship('collections', 'name')
                    ->searchable()
                    ->preload()
                    ->multiple(),
                TernaryFilter::make('is_featured')
                    ->label('Featured'),
                TernaryFilter::make('is_bestseller')
                    ->label('Bestseller'),
                TernaryFilter::make('is_new')
                    ->label('New'),
                TernaryFilter::make('is_stitched_available')
                    ->label('Stitched available'),
                TernaryFilter::make('is_unstitched_available')
                    ->label('Unstitched available'),
                SelectFilter::make('media')
                    ->label('Media')
                    ->options([
                        'missing_cover' => 'Missing cover image',
                        'has_cover' => 'Has cover image',
                        'missing_pdf' => 'Missing catalog PDF',
                        'has_pdf' => 'Has catalog PDF',
                        'missing_seo' => 'Missing SEO meta',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'missing_cover' => $query->where(function (Builder $inner): void {
                                $inner->where(function (Builder $cover): void {
                                    $cover->whereNull('cover_image')->orWhere('cover_image', '');
                                })->where(function (Builder $primary): void {
                                    $primary->whereNull('primary_image')->orWhere('primary_image', '');
                                });
                            }),
                            'has_cover' => $query->where(function (Builder $inner): void {
                                $inner->where(function (Builder $cover): void {
                                    $cover->whereNotNull('cover_image')->where('cover_image', '!=', '');
                                })->orWhere(function (Builder $primary): void {
                                    $primary->whereNotNull('primary_image')->where('primary_image', '!=', '');
                                });
                            }),
                            'missing_pdf' => $query->where(function (Builder $inner): void {
                                $inner->whereNull('catalog_pdf')->orWhere('catalog_pdf', '');
                            }),
                            'has_pdf' => $query->whereNotNull('catalog_pdf')->where('catalog_pdf', '!=', ''),
                            'missing_seo' => $query->where(function (Builder $inner): void {
                                $inner->whereNull('meta_title')
                                    ->orWhere('meta_title', '')
                                    ->orWhereNull('meta_description')
                                    ->orWhere('meta_description', '');
                            }),
                            default => $query,
                        };
                    }),
                Filter::make('price_range')
                    ->label('Price range')
                    ->form([
                        TextInput::make('min')
                            ->label('Min price (BDT)')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('max')
                            ->label('Max price (BDT)')
                            ->numeric()
                            ->minValue(0),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['min'] ?? null),
                                fn (Builder $inner): Builder => $inner->where('price_bdt', '>=', (int) $data['min'])
                            )
                            ->when(
                                filled($data['max'] ?? null),
                                fn (Builder $inner): Builder => $inner->where('price_bdt', '<=', (int) $data['max'])
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['min'] ?? null)) {
                            $indicators[] = 'Min BDT '.number_format((int) $data['min']);
                        }

                        if (filled($data['max'] ?? null)) {
                            $indicators[] = 'Max BDT '.number_format((int) $data['max']);
                        }

                        return $indicators;
                    }),
                TrashedFilter::make(),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->persistFiltersInSession()
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    ActionGroup::make([
                        Action::make('duplicate')
                            ->label('Duplicate')
                            ->action(function (Product $record) {
                                $copy = $record->replicate(['slug', 'sku']);
                                $copy->name = $record->name.' (Copy)';
                                $copy->slug = $record->slug.'-copy-'.now()->format('His');
                                $copy->sku = $record->sku.'-C'.random_int(10, 99);
                                $copy->status = 'draft';
                                $copy->published_at = null;
                                $copy->save();
                                if ($record->tags()->exists()) {
                                    $copy->tags()->sync($record->tags()->pluck('tags.id'));
                                }
                                ActivityLog::record('product.duplicated', $copy);
                            })
                            ->icon('heroicon-o-document-duplicate'),
                        Action::make('viewOnSite')
                            ->label('View on site')
                            ->icon('heroicon-o-arrow-top-right-on-square')
                            ->visible(fn (Product $record): bool => $record->status === 'published')
                            ->url(fn (Product $record): string => route('products.show', $record), shouldOpenInNewTab: true),
                    ])->dropdown(false),
                    ActionGroup::make([
                        StockActions::stockIn(),
                        StockActions::adjust(),
                        StockActions::markDamaged(),
                        StockActions::setCounted(),
                    ])->dropdown(false),
                ])
                    ->label('More')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->button()
                    ->outlined()
                    ->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    StockActions::bulkStockIn(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}

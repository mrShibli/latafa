<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\ActivityLog;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_preview')
                    ->label('Cover')
                    ->square()
                    ->height(56)
                    ->checkFileExistence(false)
                    ->getStateUsing(fn (Product $record) => $record->coverUrl()),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('sku')->label('SKU')->searchable(),
                TextColumn::make('category.name')->sortable(),
                TextColumn::make('price_bdt')->label('Price')->money('BDT', divideBy: 1)->sortable(),
                TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (Product $record) => $record->isLowStock() ? 'danger' : 'success'),
                IconColumn::make('catalog_pdf')
                    ->label('PDF')
                    ->boolean()
                    ->getStateUsing(fn (Product $record) => filled($record->catalog_pdf))
                    ->toggleable(),
                TextColumn::make('status')->badge(),
                IconColumn::make('is_featured')->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ]),
                SelectFilter::make('category')->relationship('category', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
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
                    }),
                Action::make('adjustStock')
                    ->label('Adjust stock')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->form([
                        TextInput::make('delta')->numeric()->required()->helperText('Use negative to reduce'),
                        TextInput::make('reason')->required(),
                    ])
                    ->action(function (Product $record, array $data) {
                        $record->adjustStock((int) $data['delta'], 'adjustment', $data['reason']);
                        ActivityLog::record('stock.adjusted', $record, $data);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}

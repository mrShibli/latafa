<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\ActivityLog;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->action(function () {
                    $filename = 'products-export-'.now()->format('Ymd-His').'.csv';
                    $path = storage_path('app/temp/'.$filename);
                    if (! is_dir(dirname($path))) {
                        mkdir(dirname($path), 0755, true);
                    }

                    $handle = fopen($path, 'w');
                    fputcsv($handle, ['sku', 'name', 'slug', 'price_bdt', 'stock_qty', 'status', 'category_id']);
                    Product::query()->orderBy('id')->each(function (Product $product) use ($handle) {
                        fputcsv($handle, [
                            $product->sku,
                            $product->name,
                            $product->slug,
                            $product->price_bdt,
                            $product->stock_qty,
                            $product->status,
                            $product->category_id,
                        ]);
                    });
                    fclose($handle);

                    ActivityLog::record('products.exported');

                    return response()->download($path, $filename)->deleteFileAfterSend();
                }),
            Action::make('importCsv')
                ->label('Import CSV')
                ->form([
                    FileUpload::make('file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', '.csv'])
                        ->required()
                        ->storeFiles(false),
                ])
                ->action(function (array $data) {
                    $file = $data['file'];
                    $path = $file->getRealPath();
                    $handle = fopen($path, 'r');
                    $header = fgetcsv($handle);
                    $updated = 0;

                    while (($row = fgetcsv($handle)) !== false) {
                        $record = array_combine($header, $row);
                        if (! $record || empty($record['sku'])) {
                            continue;
                        }

                        Product::query()->updateOrCreate(
                            ['sku' => $record['sku']],
                            array_filter([
                                'name' => $record['name'] ?? null,
                                'slug' => $record['slug'] ?? null,
                                'price_bdt' => isset($record['price_bdt']) ? (int) $record['price_bdt'] : null,
                                'stock_qty' => isset($record['stock_qty']) ? (int) $record['stock_qty'] : null,
                                'status' => $record['status'] ?? null,
                                'category_id' => isset($record['category_id']) ? (int) $record['category_id'] : null,
                            ], fn ($v) => $v !== null && $v !== '')
                        );
                        $updated++;
                    }
                    fclose($handle);

                    ActivityLog::record('products.imported', null, ['count' => $updated]);
                    Notification::make()->title("Imported {$updated} products")->success()->send();
                }),
            CreateAction::make(),
        ];
    }
}

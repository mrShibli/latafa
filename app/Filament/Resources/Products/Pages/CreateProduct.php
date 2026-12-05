<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\CatalogPdfService;
use App\Services\InventoryService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /** @var array<string, mixed> */
    protected array $catalogOptions = [];

    protected int $openingStock = 0;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->catalogOptions = [
            'rebuild' => (bool) ($this->data['rebuild_catalog_from_images'] ?? false),
            'from_cover' => (bool) ($this->data['build_catalog_from_cover'] ?? false),
        ];

        unset($data['rebuild_catalog_from_images'], $data['build_catalog_from_cover']);

        $this->openingStock = max(0, (int) ($data['stock_qty'] ?? 0));
        $data['stock_qty'] = 0;

        if (empty($data['cover_image']) && ! empty($data['primary_image'])) {
            $data['cover_image'] = $data['primary_image'];
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Product $product */
        $product = $this->record->fresh();

        if ($this->openingStock > 0 && $product->track_inventory) {
            app(InventoryService::class)->stockIn($product, $this->openingStock, $product->cost_bdt, 'Opening stock');
            $product->refresh();
        }
        $service = app(CatalogPdfService::class);

        if (($this->catalogOptions['rebuild'] ?? true) && ! empty($product->catalog_images)) {
            $pdf = $service->buildFromImages($product, $product->catalog_images);
            if ($pdf) {
                $product->update(['catalog_pdf' => $pdf]);
            }

            return;
        }

        if (($this->catalogOptions['from_cover'] ?? false) && empty($product->catalog_pdf)) {
            $pdf = $service->buildFromCover($product);
            if ($pdf) {
                $product->update([
                    'catalog_pdf' => $pdf,
                    'catalog_images' => $product->catalog_images ?: array_filter([$product->coverPath()]),
                ]);
            }
        }
    }
}

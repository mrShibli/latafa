<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\CatalogPdfService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** @var array<string, mixed> */
    protected array $catalogOptions = [];

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->catalogOptions = [
            'rebuild' => (bool) ($this->data['rebuild_catalog_from_images'] ?? false),
            'from_cover' => (bool) ($this->data['build_catalog_from_cover'] ?? false),
        ];

        unset($data['rebuild_catalog_from_images'], $data['build_catalog_from_cover']);

        if (empty($data['cover_image']) && ! empty($data['primary_image'])) {
            $data['cover_image'] = $data['primary_image'];
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->syncCatalogPdf();
    }

    protected function syncCatalogPdf(): void
    {
        /** @var \App\Models\Product $product */
        $product = $this->record->fresh();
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
                $images = $product->catalog_images ?: array_filter([$product->coverPath()]);
                $product->update([
                    'catalog_pdf' => $pdf,
                    'catalog_images' => $images,
                ]);
            }
        }
    }
}

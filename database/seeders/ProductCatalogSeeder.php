<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Services\CatalogPdfService;
use Illuminate\Database\Seeder;

/**
 * Builds catalog PDF packets from each product's catalog/cover images
 * so admin list + PDP have real cover URLs and downloadable PDFs.
 */
class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CatalogPdfService::class);

        Product::query()->each(function (Product $product) use ($service) {
            if (! $product->cover_image && $product->primary_image) {
                $product->cover_image = $product->primary_image;
            }

            if (empty($product->catalog_images)) {
                $product->catalog_images = array_values(array_filter([
                    $product->cover_image,
                    $product->hover_image,
                    ...(($product->gallery ?: [])),
                ]));
            }

            $product->save();

            $pdf = $service->buildFromImages($product, $product->catalog_images ?: []);
            if (! $pdf) {
                $pdf = $service->buildFromCover($product);
            }

            if ($pdf) {
                $product->update(['catalog_pdf' => $pdf]);
            }
        });
    }
}

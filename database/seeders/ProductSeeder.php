<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'unstitched-lawn' => [
                [
                    'name' => 'Noor Garden Lawn',
                    'slug' => 'noor-garden-lawn',
                    'fabric' => 'Premium Lawn',
                    'subtitle' => 'Digital print · 3-piece unstitched',
                    'price_bdt' => 2850,
                    'stitched_price_bdt' => 5200,
                    'sku' => 'LTP-UL-001',
                    'is_stitched_available' => true,
                    'image' => 'noor-garden',
                ],
                [
                    'name' => 'Saffron Meadow',
                    'slug' => 'saffron-meadow',
                    'fabric' => 'Voil Lawn',
                    'subtitle' => 'Botanical print · Dupatta included',
                    'price_bdt' => 3200,
                    'stitched_price_bdt' => 5800,
                    'sku' => 'LTP-UL-002',
                    'is_stitched_available' => true,
                    'image' => 'saffron-meadow',
                ],
                [
                    'name' => 'Ivory Darya',
                    'slug' => 'ivory-darya',
                    'fabric' => 'Cambric Lawn',
                    'subtitle' => 'Soft ivory · Everyday elegance',
                    'price_bdt' => 2450,
                    'stitched_price_bdt' => 4900,
                    'sku' => 'LTP-UL-003',
                    'is_stitched_available' => true,
                    'image' => 'ivory-darya',
                ],
            ],
            'chiffon-luxe' => [
                [
                    'name' => 'Moonlit Chiffon',
                    'slug' => 'moonlit-chiffon',
                    'fabric' => 'Pure Chiffon',
                    'subtitle' => 'Sheer layers · Soft gold thread',
                    'price_bdt' => 6800,
                    'stitched_price_bdt' => 9800,
                    'sku' => 'LTP-CL-001',
                    'is_stitched_available' => true,
                    'image' => 'moonlit-chiffon',
                ],
                [
                    'name' => 'Amber Veil',
                    'slug' => 'amber-veil',
                    'fabric' => 'Silk Chiffon',
                    'subtitle' => 'Warm amber wash · Festive drape',
                    'price_bdt' => 7400,
                    'stitched_price_bdt' => 10500,
                    'sku' => 'LTP-CL-002',
                    'is_stitched_available' => true,
                    'image' => 'amber-veil',
                ],
            ],
            'ready-to-wear' => [
                [
                    'name' => 'Karachi Kurta Set',
                    'slug' => 'karachi-kurta-set',
                    'fabric' => 'Cotton Silk',
                    'subtitle' => 'Ready-to-wear · Relaxed fit',
                    'price_bdt' => 4500,
                    'stitched_price_bdt' => null,
                    'sku' => 'LTP-RT-001',
                    'is_stitched_available' => false,
                    'image' => 'karachi-kurta',
                ],
                [
                    'name' => 'Lahore Linen Co-ord',
                    'slug' => 'lahore-linen-coord',
                    'fabric' => 'Linen Blend',
                    'subtitle' => 'Two-piece · Tailored ease',
                    'price_bdt' => 5200,
                    'stitched_price_bdt' => null,
                    'sku' => 'LTP-RT-002',
                    'is_stitched_available' => false,
                    'image' => 'lahore-linen',
                ],
                [
                    'name' => 'Quiet Ivory Pret',
                    'slug' => 'quiet-ivory-pret',
                    'fabric' => 'Khaddar',
                    'subtitle' => 'Winter pret · Minimal embroidery',
                    'price_bdt' => 3900,
                    'stitched_price_bdt' => null,
                    'sku' => 'LTP-RT-003',
                    'is_stitched_available' => false,
                    'image' => 'quiet-ivory',
                ],
            ],
            'festive-edit' => [
                [
                    'name' => 'Heirloom Tissue',
                    'slug' => 'heirloom-tissue',
                    'fabric' => 'Tissue Silk',
                    'subtitle' => 'Antique gold · Ceremony ready',
                    'price_bdt' => 12500,
                    'stitched_price_bdt' => 16800,
                    'sku' => 'LTP-FE-001',
                    'is_stitched_available' => true,
                    'image' => 'heirloom-tissue',
                ],
                [
                    'name' => 'Rosewood Gharara',
                    'slug' => 'rosewood-gharara',
                    'fabric' => 'Organza',
                    'subtitle' => 'Layered flare · Soft rose tones',
                    'price_bdt' => 14800,
                    'stitched_price_bdt' => 19200,
                    'sku' => 'LTP-FE-002',
                    'is_stitched_available' => true,
                    'image' => 'rosewood-gharara',
                ],
                [
                    'name' => 'Sitaray Banarsi',
                    'slug' => 'sitaray-banarsi',
                    'fabric' => 'Banarsi Silk',
                    'subtitle' => 'Woven motif · Statement drape',
                    'price_bdt' => 16200,
                    'stitched_price_bdt' => 21500,
                    'sku' => 'LTP-FE-003',
                    'is_stitched_available' => true,
                    'image' => 'sitaray-banarsi',
                ],
            ],
        ];

        foreach ($catalog as $categorySlug => $products) {
            $category = Category::query()->where('slug', $categorySlug)->firstOrFail();

            foreach ($products as $product) {
                $primary = "/images/products/{$product['image']}-front.webp";
                $hover = "/images/products/{$product['image']}-detail.webp";

                $gallery = [$primary, $hover, "/images/products/{$product['image']}-alt.webp"];

                Product::query()->updateOrCreate(
                    ['slug' => $product['slug']],
                    [
                        'category_id' => $category->getKey(),
                        'name' => $product['name'],
                        'fabric' => $product['fabric'],
                        'subtitle' => $product['subtitle'],
                        'price_bdt' => $product['price_bdt'],
                        'stitched_price_bdt' => $product['stitched_price_bdt'],
                        'sku' => $product['sku'],
                        'is_stitched_available' => $product['is_stitched_available'],
                        'primary_image' => $primary,
                        'cover_image' => $primary,
                        'primary_image_alt' => $product['name'].' — Latapa',
                        'hover_image' => $hover,
                        'gallery' => $gallery,
                        'catalog_images' => $gallery,
                        'description' => "{$product['name']} is crafted for Latapa's quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.",
                        'care' => "Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.",
                        'measurements' => "Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.",
                        'in_stock' => true,
                    ]
                );
            }
        }
    }
}

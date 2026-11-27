<?php

namespace Database\Seeders;

use App\Models\Fabric;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SizeChart;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UnifiedAdminSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Premium Lawn', 'Voil Lawn', 'Cambric Lawn', 'Pure Chiffon', 'Silk Chiffon', 'Cotton Silk', 'Linen Blend', 'Khaddar', 'Tissue Silk', 'Organza', 'Banarsi Silk'] as $i => $name) {
            Fabric::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => $i + 1]
            );
        }

        foreach (['New In', 'Festive', 'Bestseller', 'Restocked'] as $name) {
            Tag::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        SizeChart::query()->updateOrCreate(
            ['name' => 'Women Pret Standard'],
            [
                'unit' => 'inch',
                'is_active' => true,
                'rows' => [
                    ['size' => 'XS', 'chest' => 32, 'waist' => 26, 'hip' => 34, 'kameez' => 36, 'sleeve' => 18, 'trouser' => 37],
                    ['size' => 'S', 'chest' => 34, 'waist' => 28, 'hip' => 36, 'kameez' => 37, 'sleeve' => 18.5, 'trouser' => 38],
                    ['size' => 'M', 'chest' => 36, 'waist' => 30, 'hip' => 38, 'kameez' => 38, 'sleeve' => 19, 'trouser' => 39],
                    ['size' => 'L', 'chest' => 38, 'waist' => 32, 'hip' => 40, 'kameez' => 39, 'sleeve' => 19.5, 'trouser' => 40],
                    ['size' => 'XL', 'chest' => 40, 'waist' => 34, 'hip' => 42, 'kameez' => 40, 'sleeve' => 20, 'trouser' => 41],
                    ['size' => 'XXL', 'chest' => 42, 'waist' => 36, 'hip' => 44, 'kameez' => 41, 'sleeve' => 20.5, 'trouser' => 42],
                ],
            ]
        );

        $chartId = SizeChart::query()->where('name', 'Women Pret Standard')->value('id');

        Product::query()->each(function (Product $product) use ($chartId): void {
            $fabricName = (string) ($product->fabric ?? '');
            $fabric = $fabricName !== ''
                ? (Fabric::query()->where('name', $fabricName)->first()
                    ?? Fabric::query()->where('name', 'like', '%'.explode(' ', $fabricName)[0].'%')->first())
                : null;

            $product->update([
                'fabric_id' => $fabric?->getKey(),
                'size_chart_id' => $chartId,
                'status' => 'published',
                'stock_qty' => max((int) $product->stock_qty, 25),
                'track_inventory' => true,
                'in_stock' => true,
                'is_unstitched_available' => true,
                'enabled_sizes' => ['XS', 'S', 'M', 'L', 'XL'],
                'published_at' => now(),
                'primary_image_alt' => $product->primary_image_alt ?: ($product->name.' — Latapa'),
            ]);
        });

        $pages = [
            'home' => 'Home',
            'about' => 'About Latapa',
            'contact' => 'Contact',
            'size-guide' => 'Size Guide',
            'faq' => 'FAQ',
            'policy-delivery-returns' => 'Delivery & Returns',
            'policy-privacy' => 'Privacy Policy',
            'policy-terms' => 'Terms & Conditions',
        ];

        foreach ($pages as $slug => $title) {
            $page = Page::query()->updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'is_published' => true, 'meta_title' => $title]
            );

            if ($slug === 'home') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'hero'],
                    [
                        'sort_order' => 1,
                        'is_visible' => true,
                        'content' => [
                            'eyebrow' => 'Pakistani Atelier · Est. Quiet Luxury',
                            'title' => 'LATAPA',
                            'subtitle' => 'Editorial ethnic wear and pret—warm, tactile, and made for considered dressing.',
                            'cta_label' => 'Explore the Edit',
                            'cta_url' => '/collections/festive-edit',
                            'image' => '/images/lookbook/hero.webp',
                        ],
                    ]
                );
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'lookbook'],
                    [
                        'sort_order' => 2,
                        'content' => [
                            'title' => 'Lookbook',
                            'subtitle' => 'Muted vertical studies of drape, texture, and light.',
                        ],
                    ]
                );
            }

            if ($slug === 'about') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'manifesto'],
                    [
                        'content' => [
                            'eyebrow' => 'Our Manifesto',
                            'title' => 'Quiet luxury, rooted in craft.',
                            'body' => 'Latapa brings authentic Pakistani craftsmanship and accessible luxury—starting from BDT 1,500+—to Bangladeshi women.',
                        ],
                    ]
                );
            }

            if ($slug === 'faq') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'items'],
                    [
                        'content' => [
                            'items' => [
                                ['q' => 'Do you offer COD?', 'a' => 'Yes, Cash on Delivery is available across Bangladesh.'],
                                ['q' => 'Can I get custom stitching?', 'a' => 'Many pieces offer custom stitching with size selection at checkout.'],
                            ],
                        ],
                    ]
                );
            }

            if ($slug === 'contact') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'intro'],
                    [
                        'content' => [
                            'eyebrow' => 'Concierge',
                            'title' => 'We’re here before you buy—and after.',
                            'body' => 'Ask for real fabric videos, stitching advice, or order help.',
                        ],
                    ]
                );
            }

            if (str_starts_with($slug, 'policy-')) {
                $policyBodies = [
                    'policy-delivery-returns' => [
                        ['id' => 'shipping-rates', 'heading' => 'Shipping Rates', 'body' => 'Dhaka Metro BDT 80. Outside Dhaka Metro BDT 150.'],
                        ['id' => 'cod', 'heading' => 'Cash on Delivery', 'body' => 'COD available nationwide with call/SMS confirmation for high-value orders.'],
                        ['id' => 'open-box', 'heading' => 'Open-Box Inspection', 'body' => 'Inspect with courier present; refuse defects and contact concierge within 24 hours.'],
                        ['id' => 'exchanges', 'heading' => 'Exchanges', 'body' => 'Ready-to-wear size exchanges within 7 days if unused with tags.'],
                        ['id' => 'returns', 'heading' => 'Returns', 'body' => 'Custom-stitched garments are generally non-returnable except atelier defects.'],
                    ],
                    'policy-privacy' => [
                        ['id' => 'collect', 'heading' => 'Information We Collect', 'body' => 'Name, phone, address, and order details for fulfilment.'],
                        ['id' => 'use', 'heading' => 'How We Use Data', 'body' => 'Fulfilment, concierge, and service messages.'],
                        ['id' => 'sharing', 'heading' => 'Sharing', 'body' => 'Only with couriers/payment partners as needed. We do not sell data.'],
                        ['id' => 'rights', 'heading' => 'Your Rights', 'body' => 'Request access or deletion via hello@latapa.com.'],
                    ],
                    'policy-terms' => [
                        ['id' => 'orders', 'heading' => 'Orders', 'body' => 'Placing an order is an offer to purchase.'],
                        ['id' => 'stitching', 'heading' => 'Custom Stitching', 'body' => 'Confirmed custom pieces are made-to-order.'],
                        ['id' => 'pricing', 'heading' => 'Pricing', 'body' => 'Prices are in BDT and may change before confirmation.'],
                        ['id' => 'liability', 'heading' => 'Liability', 'body' => 'Liability is limited to order value.'],
                    ],
                ];

                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'body'],
                    ['content' => ['sections' => $policyBodies[$slug] ?? []]]
                );
            }
        }

        Setting::setMany('checkout', [
            'dhaka_fee' => 80,
            'outside_fee' => 150,
            'cod_threshold' => 10000,
            'pay_cod' => true,
            'pay_bkash' => true,
            'pay_nagad' => true,
            'pay_card' => true,
            'sla_dhaka' => '2–3 days within Dhaka Metro',
            'sla_outside' => '3–5 days nationwide',
        ]);

        Setting::setMany('general', [
            'brand_name' => 'LATAPA',
            'announcement' => 'Complimentary atelier consultation on festive orders',
            'announcement_enabled' => true,
            'whatsapp' => '8801700000000',
            'phone' => '+880 9611-900000',
            'email' => 'hello@latapa.com',
            'hours' => 'Sat–Thu · 11:00 AM – 7:00 PM',
            'copyright' => '© '.date('Y').' Latapa. All rights reserved.',
        ]);

        Setting::setMany('auth', [
            'google_login' => false,
            'facebook_login' => false,
        ]);

        \App\Models\Coupon::query()->updateOrCreate(
            ['code' => 'LATAPA10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_subtotal' => 0,
                'is_active' => true,
            ]
        );
    }
}

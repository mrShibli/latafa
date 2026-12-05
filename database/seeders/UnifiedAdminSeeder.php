<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Fabric;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SizeChart;
use App\Models\Tag;
use App\Support\SiteNavigation;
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
                'primary_image_alt' => $product->primary_image_alt ?: ($product->name.' by Latafa'),
            ]);
        });

        $pages = [
            'home' => ['Home', 'হোম'],
            'about' => ['About Latafa', 'লাতাফা সম্পর্কে'],
            'contact' => ['Contact', 'যোগাযোগ'],
            'size-guide' => ['Size Guide', 'সাইজ গাইড'],
            'faq' => ['FAQ', 'প্রশ্নোত্তর'],
            'wholesale' => ['Wholesale', 'হোলসেল'],
            'policy-delivery-returns' => ['Delivery & Returns', 'ডেলিভারি ও রিটার্ন'],
            'policy-privacy' => ['Privacy Policy', 'প্রাইভেসি পলিসি'],
            'policy-terms' => ['Terms & Conditions', 'শর্তাবলি'],
        ];

        $pageMeta = [
            'home' => [
                'meta_title' => 'Premium ethnic and festive fashion for women',
                'meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
                'meta_description' => 'Shop Latafa ethnic and festive wear designed in Bangladesh. Premium fabrics, thoughtful silhouettes, and fair pricing.',
                'meta_description_bn' => 'বাংলাদেশে ডিজাইন করা লাতাফা এথনিক ও ফেস্টিভ ওয়্যার। প্রিমিয়াম ফ্যাব্রিক, কেয়ারফুল সিলুয়েট ও ন্যায্য দাম।',
            ],
            'about' => [
                'meta_title' => 'About Latafa',
                'meta_title_bn' => 'লাতাফা সম্পর্কে',
                'meta_description' => 'Latafa designs premium ethnic and festive collections in Bangladesh — distinct design, honest fabric, fair price.',
                'meta_description_bn' => 'লাতাফা বাংলাদেশে প্রিমিয়াম এথনিক ও ফেস্টিভ কালেকশন ডিজাইন করে — স্বতন্ত্র ডিজাইন, মানসম্মত ফ্যাব্রিক, ন্যায্য দাম।',
            ],
            'contact' => [
                'meta_title' => 'Contact & Concierge',
                'meta_title_bn' => 'যোগাযোগ ও কনসিয়ার্জ',
                'meta_description' => 'WhatsApp concierge, customer care, and studio hours for Latafa Bangladesh.',
                'meta_description_bn' => 'লাতাফা বাংলাদেশের হোয়াটসঅ্যাপ কনসিয়ার্জ, কাস্টমার কেয়ার ও স্টুডিও সময়।',
            ],
            'size-guide' => [
                'meta_title' => 'Size Guide & Custom Stitching',
                'meta_title_bn' => 'সাইজ গাইড ও কাস্টম স্টিচিং',
                'meta_description' => 'Latafa size chart and custom stitching guide for ethnic wear in Bangladesh.',
                'meta_description_bn' => 'লাতাফা সাইজ চার্ট ও কাস্টম স্টিচিং গাইড।',
            ],
            'faq' => [
                'meta_title' => 'FAQ',
                'meta_title_bn' => 'প্রশ্নোত্তর',
                'meta_description' => 'Frequently asked questions about Latafa orders, stitching, and delivery.',
                'meta_description_bn' => 'লাতাফা অর্ডার, স্টিচিং ও ডেলিভারি নিয়ে প্রায় জিজ্ঞাসিত প্রশ্ন।',
            ],
            'wholesale' => [
                'meta_title' => 'Wholesale',
                'meta_title_bn' => 'হোলসেল',
                'meta_description' => 'Wholesale partnership with Latafa for boutiques and retailers in Bangladesh.',
                'meta_description_bn' => 'বাংলাদেশের বাটিক ও রিটেইলারদের জন্য লাতাফা হোলসেল পার্টনারশিপ।',
            ],
            'policy-delivery-returns' => [
                'meta_description' => 'Latafa shipping rates, COD, open-box inspection, exchanges, and returns for Bangladesh shoppers.',
                'meta_description_bn' => 'লাতাফার শিপিং রেট, সিওডি, ওপেন-বক্স ইন্সপেকশন, এক্সচেঞ্জ ও রিটার্ন নীতি।',
            ],
            'policy-privacy' => [
                'meta_description' => 'How Latafa collects, uses, and protects your personal data.',
                'meta_description_bn' => 'লাতাফা কীভাবে আপনার ব্যক্তিগত তথ্য সংগ্রহ, ব্যবহার ও সুরক্ষা করে।',
            ],
            'policy-terms' => [
                'meta_description' => 'Latafa terms for orders, custom stitching, pricing, and liability.',
                'meta_description_bn' => 'অর্ডার, কাস্টম স্টিচিং, মূল্য ও দায়বদ্ধতা সংক্রান্ত লাতাফার শর্তাবলি।',
            ],
        ];

        foreach ($pages as $slug => [$title, $titleBn]) {
            $meta = $pageMeta[$slug] ?? [];
            $page = Page::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'title_bn' => $titleBn,
                    'is_published' => true,
                    'meta_title' => $meta['meta_title'] ?? $title,
                    'meta_title_bn' => $meta['meta_title_bn'] ?? $titleBn,
                    'meta_description' => $meta['meta_description'] ?? null,
                    'meta_description_bn' => $meta['meta_description_bn'] ?? null,
                ]
            );

            if ($slug === 'home') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'hero'],
                    [
                        'sort_order' => 1,
                        'is_visible' => true,
                        'type' => 'hero',
                        'content' => [
                            'eyebrow' => 'Womens fashion · Designed in Bangladesh',
                            'eyebrow_bn' => 'উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন',
                            'title' => 'LATAFA',
                            'title_bn' => 'LATAFA',
                            'subtitle' => 'Elegant ethnic and festive wear. Design, fabric, and price held in balance.',
                            'subtitle_bn' => 'এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক আর দামের ভারসাম্য।',
                            'cta_label' => 'Explore the Edit',
                            'cta_label_bn' => 'এডিট দেখুন',
                            'cta_url' => '/collections/festive-edit',
                            'images' => [
                                ['image' => '/images/lookbook/hero.webp', 'alt' => 'Latafa festive wear', 'alt_bn' => 'লাতাফা ফেস্টিভ ওয়্যার'],
                            ],
                            'crossfade' => false,
                            'interval' => 6,
                            'fade' => 1.2,
                        ],
                    ]
                );
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'lookbook'],
                    [
                        'sort_order' => 2,
                        'content' => [
                            'title' => 'Featured pieces',
                            'title_bn' => 'নির্বাচিত পিস',
                            'subtitle' => 'Pieces chosen for silhouette, fabric hand-feel, and occasion.',
                            'subtitle_bn' => 'সিলুয়েট, ফ্যাব্রিক আর উপলক্ষ মাথায় রেখে বেছে নেওয়া পিস।',
                        ],
                    ]
                );
            }

            if ($slug === 'about') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'manifesto'],
                    [
                        'content' => [
                            'eyebrow' => 'Who we are',
                            'eyebrow_bn' => 'আমাদের পরিচয়',
                            'title' => 'Distinct design, honest fabric, fair price.',
                            'title_bn' => 'স্বতন্ত্র ডিজাইন, মানসম্মত ফ্যাব্রিক, ন্যায্য দাম।',
                            'body' => 'Latafa is a fashion brand for women. We design, source, and make premium ethnic and festive collections in Bangladesh.',
                            'body_bn' => 'লাতাফা একটি উইমেনস ফ্যাশন ব্র্যান্ড। আমরা বাংলাদেশেই ডিজাইন, সোর্সিং ও তৈরির মাধ্যমে প্রিমিয়াম এথনিক ও ফেস্টিভ কালেকশন গড়ে তুলি।',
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
                                [
                                    'q' => 'Do you offer COD?',
                                    'q_bn' => 'ক্যাশ অন ডেলিভারি আছে?',
                                    'a' => 'Yes. Cash on Delivery is available across Bangladesh.',
                                    'a_bn' => 'হ্যাঁ। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি আছে।',
                                ],
                                [
                                    'q' => 'Can I get custom stitching?',
                                    'q_bn' => 'কাস্টম স্টিচিং করা যায়?',
                                    'a' => 'Many pieces offer stitching with size selection at checkout.',
                                    'a_bn' => 'অনেক পিসে চেকআউটে সাইজ বেছে স্টিচিং নেওয়া যায়।',
                                ],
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
                            'eyebrow' => 'Client care',
                            'eyebrow_bn' => 'ক্লায়েন্ট কেয়ার',
                            'title' => 'Ask before you buy, and after.',
                            'title_bn' => 'কেনার আগেও, পরেও জিজ্ঞাসা করুন।',
                            'body' => 'Fabric details, stitching help, or order support. We reply within one business day.',
                            'body_bn' => 'ফ্যাব্রিক, স্টিচিং বা অর্ডার সাপোর্ট। এক কর্মদিবসের মধ্যে জবাব দিই।',
                        ],
                    ]
                );
            }

            if ($slug === 'wholesale') {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => 'intro'],
                    [
                        'content' => [
                            'title' => 'Wholesale with Latafa',
                            'title_bn' => 'লাতাফার হোলসেল',
                            'body' => 'Bangladesh-designed ethnic and festive collections for boutiques and retailers. Email wholesale@latafa.com for pricing and MOQ.',
                            'body_bn' => 'বাটিক ও রিটেইলারদের জন্য বাংলাদেশে ডিজাইন করা এথনিক ও ফেস্টিভ কালেকশন। মূল্য ও মোকের জন্য wholesale@latafa.com এ লিখুন।',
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
                        [
                            'id' => 'returns',
                            'heading' => 'Returns',
                            'heading_bn' => 'রিটার্ন',
                            'body' => 'We accept returns. Unstitched and ready-to-wear pieces can be returned within 7 days if unused with tags. Custom-stitched pieces can also be returned when there is a clear size or atelier issue; contact us within 48 hours of delivery.',
                            'body_bn' => 'আমরা রিটার্ন নিই। আনস্টিচড ও রেডি-টু-ওয়্যার পিস ট্যাগসহ অব্যবহৃত অবস্থায় ৭ দিনের মধ্যে ফেরত দেওয়া যায়। কাস্টম-স্টিচড পিসে সাইজ বা অ্যাটেলিয়ে সমস্যা থাকলে ডেলিভারির ৪৮ ঘণ্টার মধ্যে যোগাযোগ করলে রিটার্ন নেওয়া হয়।',
                        ],
                    ],
                    'policy-privacy' => [
                        ['id' => 'collect', 'heading' => 'Information We Collect', 'body' => 'Name, phone, address, and order details for fulfilment.'],
                        ['id' => 'use', 'heading' => 'How We Use Data', 'body' => 'Fulfilment, concierge, and service messages.'],
                        ['id' => 'sharing', 'heading' => 'Sharing', 'body' => 'Only with couriers/payment partners as needed. We do not sell data.'],
                        ['id' => 'rights', 'heading' => 'Your Rights', 'body' => 'Request access or deletion via hello@latafa.com.'],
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
            'brand_name' => 'Latafa',
            'announcement' => 'Complimentary atelier consultation on festive orders',
            'announcement_enabled' => true,
            'whatsapp' => '8801700000000',
            'phone' => '+880 9611-900000',
            'email' => 'hello@latafa.com',
            'hours' => 'Sat–Thu · 11:00 AM – 7:00 PM',
            'copyright' => '© '.date('Y').' Latafa. All rights reserved.',
        ]);

        Setting::setMany('seo', [
            'default_meta_title' => 'Premium ethnic and festive fashion for women',
            'default_meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
            'default_meta_description' => 'Latafa is a Bangladesh-designed ethnic and festive fashion brand for women. Design, fabric quality, and fair price in balance.',
            'default_meta_description_bn' => 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন ব্র্যান্ড। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।',
            'organization_name' => 'Latafa',
        ]);

        if (Setting::getValue(SiteNavigation::SETTING_GROUP, 'footer') === null) {
            Setting::setMany(SiteNavigation::SETTING_GROUP, [
                'header' => SiteNavigation::defaultHeader(),
                'footer' => SiteNavigation::defaultFooter(),
            ]);
        }

        Setting::setMany('auth', [
            'google_login' => false,
            'facebook_login' => false,
        ]);

        Coupon::query()->updateOrCreate(
            ['code' => 'LATAFA10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_subtotal' => 0,
                'is_active' => true,
                'show_on_checkout' => true,
            ]
        );
    }
}

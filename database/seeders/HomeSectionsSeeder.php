<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Seeds all home page promotional, collection, fabric, and assurance sections with demo data.
 * Safe to run on live databases: preserves an existing hero section and never alters product prices.
 */
class HomeSectionsSeeder extends Seeder
{
    public function run(): void
    {
        $home = Page::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Home',
                'title_bn' => 'হোম',
                'meta_title' => 'Premium ethnic and festive fashion for women',
                'meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
                'meta_description' => 'Shop Latafa ethnic and festive wear designed in Bangladesh. Premium fabrics, thoughtful silhouettes, and fair pricing.',
                'meta_description_bn' => 'বাংলাদেশে ডিজাইন করা লাতাফা এথনিক ও ফেস্টিভ ওয়্যার। প্রিমিয়াম ফ্যাব্রিক, কেয়ারফুল সিলুয়েট ও ন্যায্য দাম।',
                'is_published' => true,
                'robots_index' => true,
                'robots_follow' => true,
            ]
        );

        $this->seedDemoCollections();

        $categories = Category::query()->active()->orderBy('sort_order')->pluck('slug')->all();
        $catPrimary = $categories[0] ?? 'unstitched-lawn';
        $catSecondary = $categories[1] ?? $catPrimary;
        $catTertiary = $categories[2] ?? $catPrimary;
        $catFestive = in_array('festive-edit', $categories, true) ? 'festive-edit' : ($categories[3] ?? $catPrimary);

        $featuredProduct = Product::query()->visibleOnStorefront()->latest('id')->first();
        $featuredProductUrl = $featuredProduct ? '/products/'.$featuredProduct->slug : '/collections/'.$catFestive;

        PageSection::query()->firstOrCreate(
            ['page_id' => $home->getKey(), 'key' => 'hero'],
            [
                'type' => 'hero',
                'sort_order' => 1,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => "Women's fashion · Designed in Bangladesh",
                    'eyebrow_bn' => 'উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন',
                    'title' => 'LATAFA',
                    'title_bn' => 'LATAFA',
                    'subtitle' => 'Elegant ethnic and festive wear. Design, fabric, and price held in balance.',
                    'subtitle_bn' => 'এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক আর দামের ভারসাম্য।',
                    'cta_label' => 'Explore the Edit',
                    'cta_label_bn' => 'এডিট দেখুন',
                    'cta_url' => '/collections/'.$catFestive,
                    'images' => [
                        ['image' => '/images/lookbook/hero.webp', 'alt' => 'Latafa festive wear', 'alt_bn' => 'লাতাফা ফেস্টিভ ওয়্যার'],
                        ['image' => '/images/lookbook/festive-edit.webp', 'alt' => 'Latafa signature festive collection', 'alt_bn' => 'লাতাফা সিগনেচার ফেস্টিভ কালেকশন'],
                    ],
                    'crossfade' => true,
                    'interval' => 6,
                    'fade' => 1.2,
                ],
            ]
        );

        $sections = [
            'dual_banner-split-1' => [
                'type' => 'dual_banner',
                'sort_order' => 2,
                'content' => [
                    'layout' => 'full_bleed',
                    'aspect' => 'portrait',
                    'cards' => [
                        [
                            'image' => '/images/lookbook/unstitched-lawn.webp',
                            'alt' => 'Signature Unstitched Lawn three-piece collection',
                            'alt_bn' => 'সিগনেচার আনস্টিচড লন থ্রি-পিস কালেকশন',
                            'badge' => 'New Collection',
                            'badge_bn' => 'নতুন কালেকশন',
                            'badge_tone' => 'gold',
                            'title' => 'Signature Lawn 3-Piece',
                            'title_bn' => 'সিগনেচার লন থ্রি-পিস',
                            'subtitle' => 'Breathable digital & embroidered lawn cut for custom tailoring',
                            'subtitle_bn' => 'গরমের আরামদায়ক প্রিন্টেড ও এমব্রয়ডারি করা আনস্টিচড লন',
                            'cta_label' => 'Shop Unstitched',
                            'cta_label_bn' => 'লন দেখুন',
                            'cta_url' => '/collections/'.$catPrimary,
                            'text_position' => 'bottom_left',
                        ],
                        [
                            'image' => '/images/lookbook/chiffon-luxe.webp',
                            'alt' => 'Chiffon Luxe evening and festive three-piece edit',
                            'alt_bn' => 'শিফন লাক্স ফেস্টিভ থ্রি-পিস',
                            'badge' => 'Festive Edit',
                            'badge_bn' => 'ফেস্টিভ এডিট',
                            'badge_tone' => 'dark',
                            'title' => 'Chiffon & Festive Luxe',
                            'title_bn' => 'শিফন ও ফেস্টিভ লাক্স',
                            'subtitle' => 'Fluid layers with subtle antique zari and threadwork',
                            'subtitle_bn' => 'সন্ধ্যার আয়োজনের জন্য হাতে কাজ করা শিফন থ্রি-পিস',
                            'cta_label' => 'Explore Chiffon',
                            'cta_label_bn' => 'শিফন দেখুন',
                            'cta_url' => '/collections/'.$catSecondary,
                            'text_position' => 'bottom_left',
                        ],
                    ],
                ],
            ],
            'wide_banner-sale-60' => [
                'type' => 'wide_banner',
                'sort_order' => 3,
                'content' => [
                    'image' => '/images/lookbook/festive-edit.webp',
                    'image_mobile' => '/images/lookbook/lookbook-3.webp',
                    'alt' => 'Up to 60% discount archive sale banner',
                    'alt_bn' => 'সর্বোচ্চ ৬০% ডিসকাউন্ট সেল ব্যানার',
                    'width_mode' => 'contained',
                    'height' => 'compact',
                    'alignment' => 'left',
                    'overlay_strength' => 'medium',
                    'badge' => 'UP TO 60% OFF',
                    'badge_bn' => 'সর্বোচ্চ ৬০% ছাড়',
                    'badge_tone' => 'maroon',
                    'title' => 'Season End Archive Sale',
                    'title_bn' => 'সিজন এন্ড স্পেশাল ডিসকাউন্ট',
                    'subtitle' => 'Selected three-piece lawn, cambric, and festive sets at limited-time prices.',
                    'subtitle_bn' => 'নির্বাচিত লন, ক্যামব্রিক ও ফেস্টিভ থ্রি-পিসে সীমিত সময়ের বিশেষ ছাড়।',
                    'cta_label' => 'Shop the Offer',
                    'cta_label_bn' => 'অফার দেখুন',
                    'cta_url' => '/edits/eid-festive-edit',
                ],
            ],
            'collection_grid-edits' => [
                'type' => 'collection_grid',
                'sort_order' => 4,
                'content' => [
                    'eyebrow' => 'Curated Collections',
                    'eyebrow_bn' => 'বিশেষ কালেকশন',
                    'title' => 'The Season Edits',
                    'title_bn' => 'সিজনাল এডিটস ও লুকবুক',
                    'subtitle' => 'Explore new releases, upcoming previews, and signature spotlight pieces.',
                    'subtitle_bn' => 'নতুন কালেকশন, আপকামিং ড্রপ এবং নির্বাচিত পিস সরাসরি দেখুন।',
                    'layout' => 'editorial_3',
                    'cta_label' => 'Browse Full Catalog',
                    'cta_label_bn' => 'সব কালেকশন দেখুন',
                    'cta_url' => '/search',
                    'items' => [
                        [
                            'image' => '/images/lookbook/lookbook-1.webp',
                            'alt' => 'Eid Festive Edit collection',
                            'alt_bn' => 'ঈদ ফেস্টিভ এডিট',
                            'badge' => 'New Collection',
                            'badge_bn' => 'নতুন কালেকশন',
                            'badge_tone' => 'gold',
                            'title' => 'Eid & Festive Three-Piece',
                            'title_bn' => 'ঈদ ও ফেস্টিভ থ্রি-পিস',
                            'subtitle' => 'Embroidered organza & chiffon silhouettes',
                            'subtitle_bn' => 'অর্গানজা ও এমব্রয়ডারি করা শিফন কালেকশন',
                            'cta_label' => 'Explore Edit',
                            'cta_label_bn' => 'এডিট দেখুন',
                            'cta_url' => '/edits/eid-festive-edit',
                        ],
                        [
                            'image' => '/images/lookbook/lookbook-2.webp',
                            'alt' => 'Upcoming Velvet and Silk Preview',
                            'alt_bn' => 'আপকামিং ভেলভেট ও সিল্ক কালেকশন',
                            'badge' => 'Upcoming Collection',
                            'badge_bn' => 'আপকামিং কালেকশন',
                            'badge_tone' => 'dark',
                            'title' => 'Velvet & Zardozi Preview',
                            'title_bn' => 'ভেলভেট ও জরদৌজি প্রিভিউ',
                            'subtitle' => 'Launching soon · Browse ready-to-wear meanwhile',
                            'subtitle_bn' => 'শীঘ্রই আসছে · রেডি-টু-ওয়্যার দেখুন',
                            'cta_label' => 'View Preview',
                            'cta_label_bn' => 'প্রিভিউ দেখুন',
                            'cta_url' => '/collections/'.$catTertiary,
                        ],
                        [
                            'image' => '/images/lookbook/ready-to-wear.webp',
                            'alt' => 'Spotlight featured three-piece product',
                            'alt_bn' => 'স্পটলাইট থ্রি-পিস প্রোডাক্ট',
                            'badge' => 'Spotlight Piece',
                            'badge_bn' => 'জনপ্রিয় পিস',
                            'badge_tone' => 'light',
                            'title' => $featuredProduct ? $featuredProduct->name : 'Signature Pret Spotlight',
                            'title_bn' => $featuredProduct ? ($featuredProduct->name_bn ?: $featuredProduct->name) : 'সিগনেচার প্রেট স্পটলাইট',
                            'subtitle' => 'Direct link to an individual piece',
                            'subtitle_bn' => 'এক ক্লিকেই দেখুন নির্বাচিত থ্রি-পিস',
                            'cta_label' => 'View Product',
                            'cta_label_bn' => 'প্রোডাক্ট দেখুন',
                            'cta_url' => $featuredProductUrl,
                        ],
                    ],
                ],
            ],
            'home_categories' => [
                'type' => 'home_categories',
                'sort_order' => 5,
                'content' => [
                    'eyebrow' => 'Curated Categories',
                    'eyebrow_bn' => 'নির্বাচিত ক্যাটাগরি',
                    'title' => 'Shop by Edit',
                    'title_bn' => 'এডিট অনুযায়ী কিনুন',
                    'subtitle' => 'Distinct three-piece categories tailored for everyday elegance and celebration.',
                    'subtitle_bn' => 'প্রতিদিনের স্বাচ্ছন্দ্য ও উৎসবের জন্য আলাদা আলাদা ক্যাটাগরি।',
                    'columns' => 'four',
                ],
            ],
            'product_showcase-new' => [
                'type' => 'product_showcase',
                'sort_order' => 6,
                'content' => [
                    'eyebrow' => 'New Arrivals',
                    'eyebrow_bn' => 'নতুন কালেকশন',
                    'title' => 'Just Landed',
                    'title_bn' => 'সদ্য আসা থ্রি-পিস',
                    'subtitle' => 'Swipe through our newest unstitched and ready-to-wear arrivals.',
                    'subtitle_bn' => 'আমাদের নতুন আসা আনস্টিচড ও রেডি-টু-ওয়্যার কালেকশন।',
                    'source' => 'latest',
                    'limit' => 4,
                    'mobile_layout' => 'scroll',
                    'cta_label' => 'View All Pieces',
                    'cta_label_bn' => 'সব প্রোডাক্ট দেখুন',
                    'cta_url' => '/search',
                ],
            ],
            'wide_banner-upcoming' => [
                'type' => 'wide_banner',
                'sort_order' => 7,
                'content' => [
                    'image' => '/images/lookbook/lookbook-3.webp',
                    'image_mobile' => '/images/lookbook/lookbook-2.webp',
                    'alt' => 'Upcoming festive capsule collection',
                    'alt_bn' => 'আপকামিং ফেস্টিভ ক্যাপসুল কালেকশন',
                    'width_mode' => 'full',
                    'height' => 'compact',
                    'alignment' => 'center',
                    'overlay_strength' => 'strong',
                    'badge' => 'UPCOMING COLLECTION',
                    'badge_bn' => 'আপকামিং কালেকশন',
                    'badge_tone' => 'gold',
                    'title' => 'Noor-e-Mehfil Capsule',
                    'title_bn' => 'নূর-ই-মেহফিল ক্যাপসুল',
                    'subtitle' => 'Hand-worked organza dupattas and pure silk kamiz sets arriving next drop.',
                    'subtitle_bn' => 'হাতে কাজ করা অর্গানজা ওড়না ও সিল্ক কামিজ আসছে পরবর্তী ড্রপে।',
                    'cta_label' => 'Explore Festive Edit',
                    'cta_label_bn' => 'ফেস্টিভ এডিট দেখুন',
                    'cta_url' => '/collections/'.$catFestive,
                ],
            ],
            'fabric_strip-crafts' => [
                'type' => 'fabric_strip',
                'sort_order' => 8,
                'content' => [
                    'eyebrow' => 'Textile & Craft',
                    'eyebrow_bn' => 'ফ্যাব্রিক ও কারুকাজ',
                    'title' => 'Shop by Fabric',
                    'title_bn' => 'ফ্যাব্রিক অনুযায়ী বাছাই করুন',
                    'subtitle' => 'Browse three-piece suites by weave, hand-feel, and drape.',
                    'subtitle_bn' => 'কাপড়ের ধরন ও আরাম অনুযায়ী পছন্দের থ্রি-পিস খুঁজুন।',
                    'items' => [
                        [
                            'image' => '/images/lookbook/unstitched-lawn.webp',
                            'alt' => 'Premium Lawn fabric',
                            'title' => 'Premium Lawn',
                            'title_bn' => 'প্রিমিয়াম লন',
                            'subtitle' => 'Light & breathable',
                            'subtitle_bn' => 'হালকা ও আরামদায়ক',
                            'cta_url' => '/search?fabric=Premium+Lawn',
                        ],
                        [
                            'image' => '/images/lookbook/chiffon-luxe.webp',
                            'alt' => 'Pure Chiffon fabric',
                            'title' => 'Pure Chiffon',
                            'title_bn' => 'পিওর শিফন',
                            'subtitle' => 'Evening drape',
                            'subtitle_bn' => 'উৎসবের পারফেক্ট ড্রেপ',
                            'cta_url' => '/search?fabric=Pure+Chiffon',
                        ],
                        [
                            'image' => '/images/lookbook/ready-to-wear.webp',
                            'alt' => 'Cotton Silk fabric',
                            'title' => 'Cotton Silk',
                            'title_bn' => 'কটন সিল্ক',
                            'subtitle' => 'Structured sheen',
                            'subtitle_bn' => 'সফট সিল্ক ফিনিশ',
                            'cta_url' => '/search?fabric=Cotton+Silk',
                        ],
                        [
                            'image' => '/images/lookbook/festive-edit.webp',
                            'alt' => 'Organza & Tissue fabric',
                            'title' => 'Organza & Tissue',
                            'title_bn' => 'অর্গানজা ও টিস্যু',
                            'subtitle' => 'Festive heirlooms',
                            'subtitle_bn' => 'ফেস্টিভ কালেকশন',
                            'cta_url' => '/collections/'.$catFestive,
                        ],
                    ],
                ],
            ],
            'lookbook' => [
                'type' => 'lookbook',
                'sort_order' => 9,
                'content' => [
                    'eyebrow' => 'Best Sellers',
                    'eyebrow_bn' => 'বেস্ট সেলার',
                    'title' => 'Featured pieces',
                    'title_bn' => 'নির্বাচিত পিস',
                    'subtitle' => 'Pieces chosen for silhouette, fabric hand-feel, and occasion.',
                    'subtitle_bn' => 'সিলুয়েট, ফ্যাব্রিক আর উপলক্ষ মাথায় রেখে বেছে নেওয়া পিস।',
                ],
            ],
            'brand_promises-trust' => [
                'type' => 'brand_promises',
                'sort_order' => 10,
                'content' => [
                    'items' => [
                        [
                            'icon' => 'sparkles',
                            'title' => 'Verified Before Dispatch',
                            'title_bn' => 'যাচাইকৃত ফ্যাব্রিক ও ফিনিশ',
                            'body' => 'Every three-piece, embroidery panel, and dupatta is checked by hand.',
                            'body_bn' => 'প্রতিটি থ্রি-পিস, এমব্রয়ডারি ও ওড়নার মান হাতে যাচাই করা।',
                        ],
                        [
                            'icon' => 'truck',
                            'title' => 'Cash on Delivery',
                            'title_bn' => 'সারা দেশে ক্যাশ অন ডেলিভারি',
                            'body' => '2–3 days inside Dhaka Metro and 3–5 days across all 64 districts.',
                            'body_bn' => 'ঢাকায় ২–৩ দিনে এবং সারা দেশে ৩–৫ দিনে নিরাপদ ডেলিভারি।',
                        ],
                        [
                            'icon' => 'shield',
                            'title' => '7-Day Easy Exchange',
                            'title_bn' => '৭ দিনে সহজ এক্সচেঞ্জ',
                            'body' => 'Simple size or piece exchange on unused items with original tags.',
                            'body_bn' => 'অব্যবহৃত পণ্যে ট্যাগসহ ৭ দিনের মধ্যে সহজ এক্সচেঞ্জ সুবিধা।',
                        ],
                        [
                            'icon' => 'chat',
                            'title' => 'Atelier Concierge',
                            'title_bn' => 'ড্রেপ ভিডিও ও কনসিয়ার্জ',
                            'body' => 'Request fabric videos or custom stitching advice before ordering.',
                            'body_bn' => 'অর্ডারের আগে কাপড়ের ভিডিও ও কাস্টম স্টিচিং পরামর্শ নিন।',
                        ],
                    ],
                ],
            ],
        ];

        foreach ($sections as $key => $config) {
            PageSection::query()->updateOrCreate(
                ['page_id' => $home->getKey(), 'key' => $key],
                [
                    'type' => $config['type'],
                    'sort_order' => $config['sort_order'],
                    'is_visible' => true,
                    'content' => $config['content'],
                ]
            );
        }
    }

    private function seedDemoCollections(): void
    {
        $demoCollections = [
            [
                'slug' => 'eid-festive-edit',
                'name' => 'Eid Festive Edit',
                'name_bn' => 'ঈদ ফেস্টিভ এডিট',
                'description' => 'Hand-embellished chiffon, tissue, and organza three-piece ensembles curated for festive evenings.',
                'description_bn' => 'উৎসবের সন্ধ্যার জন্য হাতে কাজ করা শিফন, টিস্যু ও অর্গানজা থ্রি-পিস কালেকশন।',
                'hero_image' => '/images/lookbook/festive-edit.webp',
            ],
            [
                'slug' => 'summer-lawn-edit',
                'name' => 'Signature Lawn Edit',
                'name_bn' => 'সিগনেচার লন এডিট',
                'description' => 'Breathable printed and embroidered lawn suits designed for effortless daytime elegance.',
                'description_bn' => 'গরমের আরামদায়ক প্রিন্টেড ও এমব্রয়ডারি করা লন থ্রি-পিস কালেকশন।',
                'hero_image' => '/images/lookbook/unstitched-lawn.webp',
            ],
        ];

        $productIds = Product::query()->visibleOnStorefront()->latest('id')->take(6)->pluck('id')->all();

        foreach ($demoCollections as $data) {
            $collection = Collection::query()->firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'name_bn' => $data['name_bn'],
                    'description' => $data['description'],
                    'description_bn' => $data['description_bn'],
                    'hero_image' => $data['hero_image'],
                    'is_published' => true,
                    'robots_index' => true,
                    'robots_follow' => true,
                ]
            );

            if ($productIds !== [] && $collection->products()->count() === 0) {
                $syncData = [];
                foreach ($productIds as $order => $id) {
                    $syncData[$id] = ['sort_order' => $order + 1];
                }
                $collection->products()->syncWithoutDetaching($syncData);
            }
        }
    }
}

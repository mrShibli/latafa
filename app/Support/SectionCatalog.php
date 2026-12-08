<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Every page section the storefront reads: its fields, what each one changes, and an example.
 *
 * Field kinds: text, textarea, image, link, toggle, number, select, list (repeating rows with sub-fields).
 * Text fields marked bilingual also accept a "<name>_bn" Bangla value.
 *
 * @phpstan-type Field array{name: string, label: string, kind: string, bilingual?: bool, help?: string, options?: array<string, string>, fields?: list<array<string, mixed>>}
 * @phpstan-type SectionType array{label: string, description: string, fields: list<Field>, example: array<string, mixed>}
 */
class SectionCatalog
{
    /** Reusable blocks that can be added to About, Contact, Wholesale and new pages. */
    public const BLOCKS = ['text', 'image_text', 'banner', 'faq_list', 'call_to_action'];

    /** Repeatable editorial and promotional blocks designed for the home page (and custom pages). */
    public const HOME_BLOCKS = ['dual_banner', 'wide_banner', 'collection_grid', 'product_showcase', 'fabric_strip', 'brand_promises'];

    /** Page slugs with their own route and layout; any other slug is a custom page at /pages/{slug}. */
    public const SYSTEM_PAGES = [
        'home' => ['hero', 'home_categories', 'lookbook'],
        'about' => ['manifesto', 'block_edit', 'block_craft', 'cta'],
        'faq' => ['items'],
        'contact' => ['intro'],
        'wholesale' => ['intro'],
        'size-guide' => ['intro'],
    ];

    /** System pages that also accept reusable blocks below their own sections. */
    public const PAGES_WITH_BLOCKS = ['about', 'contact', 'wholesale'];

    /**
     * @return array<string, SectionType>
     */
    public static function types(): array
    {
        $eyebrow = ['name' => 'eyebrow', 'label' => 'Small heading above the title', 'kind' => 'text', 'bilingual' => true];
        $title = ['name' => 'title', 'label' => 'Title', 'kind' => 'text', 'bilingual' => true];
        $body = ['name' => 'body', 'label' => 'Text', 'kind' => 'textarea', 'bilingual' => true];
        $image = ['name' => 'image', 'label' => 'Image', 'kind' => 'image', 'help' => 'Portrait, at least 1200 px tall. WebP or JPG.'];
        $ctaLabel = ['name' => 'cta_label', 'label' => 'Button text', 'kind' => 'text', 'bilingual' => true];
        $ctaUrl = ['name' => 'cta_url', 'label' => 'Button link', 'kind' => 'link', 'help' => 'A page on this site such as /contact, or a full https:// address.'];

        return [
            'hero' => [
                'label' => 'Home · Hero',
                'description' => 'The large first screen of the home page. One image stays still; with two or more you can turn on a slow crossfade.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    $ctaLabel,
                    $ctaUrl,
                    [
                        'name' => 'images', 'label' => 'Hero images', 'kind' => 'list',
                        'help' => 'Drag to reorder. The first image loads first and is the one shown to visitors who turned off animations.',
                        'fields' => [
                            ['name' => 'image', 'label' => 'Image', 'kind' => 'image', 'help' => 'Landscape, at least 2000 px wide.'],
                            ['name' => 'image_mobile', 'label' => 'Phone image (optional)', 'kind' => 'image', 'help' => 'Portrait, about 1080 × 1600. Leave empty to use the main image.'],
                            ['name' => 'alt', 'label' => 'Describe the image', 'kind' => 'text', 'bilingual' => true, 'help' => 'For search engines and screen readers.'],
                        ],
                    ],
                    ['name' => 'crossfade', 'label' => 'Crossfade between images', 'kind' => 'toggle', 'requires_rows' => ['images', 2], 'help' => 'The current image slowly fades out while the next fades in. No sliding, no arrows.'],
                    ['name' => 'interval', 'label' => 'Seconds per image', 'kind' => 'number', 'requires_toggle' => 'crossfade', 'help' => 'Default 6. Between 3 and 20.'],
                    ['name' => 'fade', 'label' => 'Fade length (seconds)', 'kind' => 'number', 'requires_toggle' => 'crossfade', 'help' => 'Default 1.2. Between 0.4 and 3.'],
                    ['name' => 'image', 'label' => 'Single image (older format)', 'kind' => 'image', 'legacy' => true],
                ],
                'example' => [
                    'eyebrow' => "Women's fashion · Designed in Bangladesh",
                    'eyebrow_bn' => 'উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন',
                    'title' => 'LATAFA',
                    'subtitle' => 'Elegant ethnic and festive wear.',
                    'subtitle_bn' => 'এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার।',
                    'cta_label' => 'Explore the Edit',
                    'cta_label_bn' => 'এডিট দেখুন',
                    'cta_url' => '/collections/festive-edit',
                    'images' => [
                        ['image' => '/images/lookbook/hero.webp', 'alt' => 'Model in festive chiffon', 'alt_bn' => 'ফেস্টিভ শিফনে মডেল'],
                        ['image' => '/images/lookbook/festive-edit.webp', 'alt' => 'The festive edit'],
                    ],
                    'crossfade' => true,
                    'interval' => 6,
                    'fade' => 1.2,
                ],
            ],
            'home_categories' => [
                'label' => 'Home · Shop by Edit (Categories)',
                'description' => 'Displays active categories marked "Show on home". Drag to choose where Categories appear on the home page.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    ['name' => 'columns', 'label' => 'Desktop columns', 'kind' => 'select', 'options' => ['four' => '4 columns', 'three' => '3 columns']],
                    $ctaLabel,
                    $ctaUrl,
                ],
                'example' => [
                    'eyebrow' => 'Curated Categories',
                    'eyebrow_bn' => 'নির্বাচিত ক্যাটাগরি',
                    'title' => 'Shop by Edit',
                    'title_bn' => 'এডিট অনুযায়ী কিনুন',
                    'subtitle' => 'Signature three-piece silhouettes designed for everyday grace and festive evenings.',
                    'subtitle_bn' => 'প্রতিদিনের স্বাচ্ছন্দ্য ও উৎসবের সন্ধ্যার জন্য স্বতন্ত্র থ্রি-পিস সিলুয়েট।',
                    'columns' => 'four',
                ],
            ],
            'dual_banner' => [
                'label' => 'Home · Dual Banner (2 Images)',
                'description' => 'Two side-by-side promo or collection cards with titles, discount/status badges, and links to categories, edits, or products.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'layout', 'label' => 'Width & spacing', 'kind' => 'select', 'options' => [
                        'full_bleed' => 'Full width edge-to-edge (2 touching panels)',
                        'contained' => 'Contained with spacing',
                    ]],
                    ['name' => 'aspect', 'label' => 'Image ratio', 'kind' => 'select', 'options' => [
                        'portrait' => 'Portrait (4:5)',
                        'square' => 'Square (1:1)',
                        'landscape' => 'Landscape (4:3)',
                    ]],
                    [
                        'name' => 'cards',
                        'label' => 'Promo cards (2 recommended)',
                        'kind' => 'list',
                        'fields' => [
                            ['name' => 'image', 'label' => 'Image', 'kind' => 'image', 'preset' => 'dual_split', 'help' => 'Best size: 1200×1500 px (4:5) or 1200×1200 px (1:1).'],
                            ['name' => 'alt', 'label' => 'Image alt text', 'kind' => 'text', 'bilingual' => true],
                            ['name' => 'badge', 'label' => 'Badge / offer tag', 'kind' => 'text', 'bilingual' => true, 'help' => 'e.g. NEW COLLECTION, 60% OFF, UPCOMING'],
                            ['name' => 'badge_tone', 'label' => 'Badge colour', 'kind' => 'select', 'options' => [
                                'dark' => 'Charcoal',
                                'maroon' => 'Brand Maroon (Sale / Highlight)',
                                'gold' => 'Antique Gold (New / Upcoming)',
                                'light' => 'Ivory Light',
                            ]],
                            $title,
                            ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'text', 'bilingual' => true],
                            $ctaLabel,
                            $ctaUrl,
                            ['name' => 'text_position', 'label' => 'Text position', 'kind' => 'select', 'options' => [
                                'bottom_left' => 'Bottom left',
                                'bottom_center' => 'Bottom center',
                                'center' => 'Center',
                            ]],
                        ],
                    ],
                ],
                'example' => [
                    'layout' => 'full_bleed',
                    'aspect' => 'portrait',
                    'cards' => [
                        [
                            'image' => '/images/lookbook/unstitched-lawn.webp',
                            'alt' => 'Unstitched Signature Lawn',
                            'badge' => 'New Collection',
                            'badge_bn' => 'নতুন কালেকশন',
                            'badge_tone' => 'gold',
                            'title' => 'Signature Lawn 3-Piece',
                            'title_bn' => 'সিগনেচার লন থ্রি-পিস',
                            'subtitle' => 'Breathable digital prints for warm days',
                            'subtitle_bn' => 'গরমের দিনের জন্য আরামদায়ক প্রিন্টেড লন',
                            'cta_label' => 'Shop Lawn',
                            'cta_label_bn' => 'লন দেখুন',
                            'cta_url' => '/collections/unstitched-lawn',
                            'text_position' => 'bottom_left',
                        ],
                        [
                            'image' => '/images/lookbook/chiffon-luxe.webp',
                            'alt' => 'Chiffon Luxe Festive Wear',
                            'badge' => 'Festive Edit',
                            'badge_bn' => 'ফেস্টিভ এডিট',
                            'badge_tone' => 'dark',
                            'title' => 'Chiffon Luxe',
                            'title_bn' => 'শিফন লাক্স',
                            'subtitle' => 'Hand-embellished evening silhouettes',
                            'subtitle_bn' => 'সন্ধ্যার আয়োজনের জন্য হাতে কাজ করা শিফন',
                            'cta_label' => 'Explore Chiffon',
                            'cta_label_bn' => 'শিফন দেখুন',
                            'cta_url' => '/collections/chiffon-luxe',
                            'text_position' => 'bottom_left',
                        ],
                    ],
                ],
            ],
            'wide_banner' => [
                'label' => 'Home · Wide Slim Banner',
                'description' => 'A wide, low-height panoramic strip for promotions (e.g. 60% discount), new arrivals, or upcoming collection teasers.',
                'fields' => [
                    ['name' => 'image', 'label' => 'Banner image (Desktop)', 'kind' => 'image', 'preset' => 'wide_banner', 'help' => 'Wide panoramic photo, e.g. 1920×720 px (21:9).'],
                    ['name' => 'image_mobile', 'label' => 'Phone image (optional)', 'kind' => 'image', 'preset' => 'dual_split', 'help' => 'Optional portrait/4:5 image so mobile crops cleanly.'],
                    ['name' => 'alt', 'label' => 'Image alt text', 'kind' => 'text', 'bilingual' => true],
                    ['name' => 'width_mode', 'label' => 'Width', 'kind' => 'select', 'options' => [
                        'contained' => 'Contained (max width with margins)',
                        'full' => 'Full screen width',
                    ]],
                    ['name' => 'height', 'label' => 'Banner height', 'kind' => 'select', 'options' => [
                        'compact' => 'Slim (low height)',
                        'medium' => 'Medium',
                        'tall' => 'Tall',
                    ]],
                    ['name' => 'alignment', 'label' => 'Text alignment', 'kind' => 'select', 'options' => [
                        'left' => 'Left',
                        'center' => 'Center',
                        'right' => 'Right',
                    ]],
                    ['name' => 'overlay_strength', 'label' => 'Background scrim darkness', 'kind' => 'select', 'options' => [
                        'medium' => 'Medium (balanced)',
                        'soft' => 'Soft (bright photos)',
                        'strong' => 'Strong (high contrast text)',
                    ]],
                    ['name' => 'badge', 'label' => 'Highlight badge (e.g. 60% OFF)', 'kind' => 'text', 'bilingual' => true],
                    ['name' => 'badge_tone', 'label' => 'Badge colour', 'kind' => 'select', 'options' => [
                        'maroon' => 'Brand Maroon (Sale / Offer)',
                        'gold' => 'Antique Gold (Upcoming / New)',
                        'dark' => 'Charcoal',
                        'light' => 'Ivory Light',
                    ]],
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    $ctaLabel,
                    $ctaUrl,
                ],
                'example' => [
                    'image' => '/images/lookbook/festive-edit.webp',
                    'alt' => 'Season End Sale up to 60% off',
                    'width_mode' => 'contained',
                    'height' => 'compact',
                    'alignment' => 'left',
                    'overlay_strength' => 'medium',
                    'badge' => 'UP TO 60% OFF',
                    'badge_bn' => 'সর্বোচ্চ ৬০% ছাড়',
                    'badge_tone' => 'maroon',
                    'title' => 'Season End Archive Sale',
                    'title_bn' => 'সিজন এন্ড আর্কাইভ সেল',
                    'subtitle' => 'Selected lawn, cambric, and festive three-piece suites at limited-time savings.',
                    'subtitle_bn' => 'নির্বাচিত লন, ক্যামব্রিক ও ফেস্টিভ থ্রি-পিসে সীমিত সময়ের বিশেষ ছাড়।',
                    'cta_label' => 'Shop the Sale',
                    'cta_label_bn' => 'অফার দেখুন',
                    'cta_url' => '/collections/festive-edit',
                ],
            ],
            'collection_grid' => [
                'label' => 'Home · Collections Grid',
                'description' => 'Multi-image collections showcase (editorial 3-card mosaic or 2/3/4-column cards) with titles and direct links.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    ['name' => 'layout', 'label' => 'Grid layout', 'kind' => 'select', 'options' => [
                        'editorial_3' => 'Editorial 3 (1 large left + 2 stacked right)',
                        'grid_3' => '3 Columns',
                        'grid_4' => '4 Columns',
                        'grid_2' => '2 Columns',
                    ]],
                    $ctaLabel,
                    $ctaUrl,
                    [
                        'name' => 'items',
                        'label' => 'Collection cards',
                        'kind' => 'list',
                        'fields' => [
                            ['name' => 'image', 'label' => 'Image', 'kind' => 'image', 'preset' => 'editorial_portrait'],
                            ['name' => 'alt', 'label' => 'Image alt text', 'kind' => 'text', 'bilingual' => true],
                            ['name' => 'badge', 'label' => 'Badge / status', 'kind' => 'text', 'bilingual' => true, 'help' => 'e.g. New Collection, Upcoming, Up to 60% Off'],
                            ['name' => 'badge_tone', 'label' => 'Badge colour', 'kind' => 'select', 'options' => [
                                'dark' => 'Charcoal',
                                'maroon' => 'Brand Maroon',
                                'gold' => 'Antique Gold',
                                'light' => 'Ivory Light',
                            ]],
                            $title,
                            ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'text', 'bilingual' => true],
                            $ctaLabel,
                            $ctaUrl,
                        ],
                    ],
                ],
                'example' => [
                    'eyebrow' => 'Collections',
                    'eyebrow_bn' => 'কালেকশনস',
                    'title' => 'The Season Edits',
                    'title_bn' => 'সিজনের বিশেষ কালেকশন',
                    'layout' => 'editorial_3',
                    'items' => [
                        [
                            'image' => '/images/lookbook/lookbook-1.webp',
                            'badge' => 'New Collection',
                            'badge_bn' => 'নতুন কালেকশন',
                            'badge_tone' => 'gold',
                            'title' => 'Eid Festive Edit',
                            'title_bn' => 'ঈদ ফেস্টিভ এডিট',
                            'subtitle' => 'Organza & embroidered chiffon 3-piece sets',
                            'subtitle_bn' => 'অর্গানজা ও এমব্রয়ডারি করা শিফন থ্রি-পিস',
                            'cta_label' => 'Explore',
                            'cta_label_bn' => 'দেখুন',
                            'cta_url' => '/collections/festive-edit',
                        ],
                        [
                            'image' => '/images/lookbook/lookbook-2.webp',
                            'badge' => 'Upcoming',
                            'badge_bn' => 'আপকামিং',
                            'badge_tone' => 'dark',
                            'title' => 'Winter Velvet Preview',
                            'title_bn' => 'উইন্টার ভেলভেট প্রিভিউ',
                            'subtitle' => 'Arriving next week · Reserve alerts open',
                            'subtitle_bn' => 'আগামী সপ্তাহে আসছে',
                            'cta_label' => 'Preview',
                            'cta_label_bn' => 'প্রিভিউ',
                            'cta_url' => '/collections/ready-to-wear',
                        ],
                        [
                            'image' => '/images/lookbook/lookbook-3.webp',
                            'badge' => '60% Off',
                            'badge_bn' => '৬০% ছাড়',
                            'badge_tone' => 'maroon',
                            'title' => 'Past Season Archive',
                            'title_bn' => 'আর্কাইভ ক্লিয়ারেন্স',
                            'subtitle' => 'Limited sizes remaining',
                            'subtitle_bn' => 'সীমিত স্টক বাকি',
                            'cta_label' => 'Shop Archive',
                            'cta_label_bn' => 'দেখুন',
                            'cta_url' => '/collections/unstitched-lawn',
                        ],
                    ],
                ],
            ],
            'product_showcase' => [
                'label' => 'Home · Product Showcase Row',
                'description' => 'Display products filtered by Sale/Discount, Upcoming, New Arrivals, Best Sellers, or a specific Category or Edit.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    ['name' => 'source', 'label' => 'Which products to show', 'kind' => 'select', 'options' => [
                        'latest' => 'Latest Products',
                        'new' => 'New Arrivals (marked New)',
                        'bestseller' => 'Best Sellers (marked Bestseller)',
                        'featured' => 'Featured Pieces (marked Featured)',
                        'on_sale' => 'On Sale (Compare-at price higher than selling price)',
                        'upcoming' => 'Upcoming / Coming Soon',
                        'category' => 'Specific Category',
                        'collection' => 'Specific Edit / Collection',
                    ]],
                    ['name' => 'category_slug', 'label' => 'Choose Category', 'kind' => 'entity_select', 'entity' => 'category', 'requires_value' => ['source', 'category']],
                    ['name' => 'collection_slug', 'label' => 'Choose Edit / Collection', 'kind' => 'entity_select', 'entity' => 'collection', 'requires_value' => ['source', 'collection']],
                    ['name' => 'limit', 'label' => 'Number of products (2–12)', 'kind' => 'number', 'help' => 'Default 4. Shows 4 per row on desktop.'],
                    ['name' => 'mobile_layout', 'label' => 'Mobile layout', 'kind' => 'select', 'options' => [
                        'scroll' => 'Horizontal swipe carousel (saves vertical space)',
                        'grid' => '2-column grid',
                    ]],
                    $ctaLabel,
                    $ctaUrl,
                ],
                'example' => [
                    'eyebrow' => 'New Arrivals',
                    'eyebrow_bn' => 'নতুন কালেকশন',
                    'title' => 'Just Landed',
                    'title_bn' => 'সদ্য আসা থ্রি-পিস',
                    'subtitle' => 'Freshly tailored unstitched and pret pieces from our Dhaka studio.',
                    'subtitle_bn' => 'ঢাকা স্টুডিও থেকে সদ্য আসা আনস্টিচড ও রেডি-টু-ওয়্যার পিস।',
                    'source' => 'latest',
                    'limit' => 4,
                    'mobile_layout' => 'scroll',
                    'cta_label' => 'View All',
                    'cta_label_bn' => 'সব দেখুন',
                    'cta_url' => '/search',
                ],
            ],
            'fabric_strip' => [
                'label' => 'Home · Shop by Fabric',
                'description' => 'Browse strip highlighting signature three-piece fabrics (Lawn, Chiffon, Silk, Organza) with direct filter links.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    [
                        'name' => 'items',
                        'label' => 'Fabric tiles',
                        'kind' => 'list',
                        'fields' => [
                            ['name' => 'image', 'label' => 'Fabric image', 'kind' => 'image', 'preset' => 'square'],
                            ['name' => 'alt', 'label' => 'Image alt text', 'kind' => 'text', 'bilingual' => true],
                            $title,
                            ['name' => 'subtitle', 'label' => 'Short note', 'kind' => 'text', 'bilingual' => true],
                            $ctaUrl,
                        ],
                    ],
                ],
                'example' => [
                    'eyebrow' => 'Textile & Craft',
                    'eyebrow_bn' => 'ফ্যাব্রিক ও কারুকাজ',
                    'title' => 'Shop by Fabric',
                    'title_bn' => 'ফ্যাব্রিক অনুযায়ী বাছাই করুন',
                    'items' => [
                        ['image' => '/images/lookbook/unstitched-lawn.webp', 'title' => 'Premium Lawn', 'title_bn' => 'প্রিমিয়াম লন', 'subtitle' => 'Breathable summer drape', 'subtitle_bn' => 'গরমের আরামদায়ক লন', 'cta_url' => '/search?fabric=Premium+Lawn'],
                        ['image' => '/images/lookbook/chiffon-luxe.webp', 'title' => 'Pure Chiffon', 'title_bn' => 'পিওর শিফন', 'subtitle' => 'Fluid evening layers', 'subtitle_bn' => 'উৎসবের জন্য উপযোগী', 'cta_url' => '/search?fabric=Pure+Chiffon'],
                    ],
                ],
            ],
            'brand_promises' => [
                'label' => 'Home · Brand Assurance Strip',
                'description' => 'A subtle 3 or 4 column trust strip (fabric check, COD across Bangladesh, easy exchange, concierge).',
                'fields' => [
                    $eyebrow,
                    $title,
                    [
                        'name' => 'items',
                        'label' => 'Assurance items (3–4 recommended)',
                        'kind' => 'list',
                        'fields' => [
                            ['name' => 'icon', 'label' => 'Icon', 'kind' => 'select', 'options' => [
                                'sparkles' => 'Craft & Fabric',
                                'truck' => 'Nationwide Delivery / COD',
                                'shield' => 'Quality & Exchange',
                                'chat' => 'WhatsApp Concierge',
                            ]],
                            $title,
                            ['name' => 'body', 'label' => 'Short description', 'kind' => 'text', 'bilingual' => true],
                        ],
                    ],
                ],
                'example' => [
                    'items' => [
                        ['icon' => 'sparkles', 'title' => 'Checked Before Dispatch', 'title_bn' => 'যাচাইকৃত ফ্যাব্রিক ও ফিনিশ', 'body' => 'Every stitch, weave, and dupatta verified by hand.', 'body_bn' => 'প্রতিটি থ্রি-পিস ও ওড়নার মান হাতে যাচাই করা।'],
                        ['icon' => 'truck', 'title' => 'Cash on Delivery', 'title_bn' => 'সারা দেশে ক্যাশ অন ডেলিভারি', 'body' => 'Fast doorstep delivery across all 64 districts.', 'body_bn' => '৬৪ জেলায় দ্রুত হোম ডেলিভারি।'],
                        ['icon' => 'shield', 'title' => '7-Day Easy Exchange', 'title_bn' => '৭ দিনে সহজ এক্সচেঞ্জ', 'body' => 'Hassle-free size or piece exchange on unused items.', 'body_bn' => 'অব্যবহৃত পণ্যে সহজ সাইজ ও পিস এক্সচেঞ্জ।'],
                        ['icon' => 'chat', 'title' => 'Atelier Concierge', 'title_bn' => 'ড্রেপ ভিডিও ও কনসিয়ার্জ', 'body' => 'Ask for fabric drape videos and sizing help anytime.', 'body_bn' => 'কেনার আগে কাপড়ের ভিডিও ও সাইজ সহায়তা।'],
                    ],
                ],
            ],
            'lookbook' => [
                'label' => 'Home · Featured pieces grid',
                'description' => 'The main product grid on the home page. Drag to reorder where it appears.',
                'fields' => [
                    $eyebrow,
                    $title,
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'textarea', 'bilingual' => true],
                    $ctaLabel,
                    $ctaUrl,
                ],
                'example' => [
                    'eyebrow' => 'Best Sellers',
                    'eyebrow_bn' => 'বেস্ট সেলার',
                    'title' => 'Featured pieces',
                    'title_bn' => 'নির্বাচিত পিস',
                ],
            ],
            'manifesto' => [
                'label' => 'About · Opening statement',
                'description' => 'The first block of the About page.',
                'fields' => [$eyebrow, $title, $body],
                'example' => ['eyebrow' => 'Who we are', 'title' => 'Distinct design, honest fabric, fair price.', 'body' => 'Latafa is a women\'s fashion brand.'],
            ],
            'block_edit' => [
                'label' => 'About · Design block (image left)',
                'description' => 'Image with text about design, second block of the About page.',
                'fields' => [$eyebrow, $title, $body, $image],
                'example' => ['eyebrow' => 'The Edit', 'title' => 'Designed for Bangladesh', 'body' => 'From breathable lawn to festive chiffon.', 'image' => '/images/lookbook/chiffon-luxe.webp'],
            ],
            'block_craft' => [
                'label' => 'About · Craft block (image right)',
                'description' => 'Image with text about fabric and finishing, third block of the About page.',
                'fields' => [$eyebrow, $title, $body, $image],
                'example' => ['eyebrow' => 'Craftsmanship & Fabric', 'title' => 'Verified before it leaves us', 'body' => 'Colour, stitch and finish checked before dispatch.', 'image' => '/images/lookbook/lookbook-1.webp'],
            ],
            'cta' => [
                'label' => 'About · Closing call to action',
                'description' => 'The last block of the About page with one button.',
                'fields' => [$title, $body, $ctaLabel, $ctaUrl],
                'example' => ['title' => 'An atelier you can message', 'body' => 'Want a fabric video before you buy?', 'cta_label' => 'Meet Concierge', 'cta_url' => '/contact'],
            ],
            'items' => [
                'label' => 'FAQ · Questions',
                'description' => 'Every question and answer on the FAQ page, in order. Also used for Google FAQ results.',
                'fields' => [[
                    'name' => 'items', 'label' => 'Questions', 'kind' => 'list',
                    'fields' => [
                        ['name' => 'q', 'label' => 'Question', 'kind' => 'text', 'bilingual' => true],
                        ['name' => 'a', 'label' => 'Answer', 'kind' => 'textarea', 'bilingual' => true],
                    ],
                ]],
                'example' => ['items' => [['q' => 'Do you offer COD?', 'q_bn' => 'ক্যাশ অন ডেলিভারি আছে?', 'a' => 'Yes, across Bangladesh.', 'a_bn' => 'হ্যাঁ, সারা বাংলাদেশে।']]],
            ],
            'intro' => [
                'label' => 'Page introduction',
                'description' => 'The heading and short text at the top of Contact, Wholesale or Size guide.',
                'fields' => [$eyebrow, $title, $body],
                'example' => ['eyebrow' => 'Client care', 'title' => 'Ask before you buy, and after.', 'body' => 'We reply within one business day.'],
            ],
            'body' => [
                'label' => 'Policy · Clauses',
                'description' => 'The numbered clauses of a policy page. Each clause gets its own link anchor.',
                'fields' => [[
                    'name' => 'sections', 'label' => 'Clauses', 'kind' => 'list',
                    'fields' => [
                        ['name' => 'id', 'label' => 'Anchor (optional)', 'kind' => 'text', 'help' => 'Short id for links, e.g. returns'],
                        ['name' => 'heading', 'label' => 'Heading', 'kind' => 'text', 'bilingual' => true],
                        ['name' => 'body', 'label' => 'Text', 'kind' => 'textarea', 'bilingual' => true],
                    ],
                ]],
                'example' => ['sections' => [['id' => 'returns', 'heading' => 'Returns', 'heading_bn' => 'রিটার্ন', 'body' => 'Returns within 7 days if unused with tags.']]],
            ],
            'text' => [
                'label' => 'Block · Text',
                'description' => 'A heading with a paragraph, centred.',
                'fields' => [$eyebrow, $title, $body],
                'example' => ['eyebrow' => 'Our promise', 'title' => 'Made to last', 'body' => 'Every piece is checked by hand.'],
            ],
            'image_text' => [
                'label' => 'Block · Image with text',
                'description' => 'An image beside a heading, text and optional button.',
                'fields' => [
                    $eyebrow, $title, $body, $image,
                    ['name' => 'image_side', 'label' => 'Image side', 'kind' => 'select', 'options' => ['left' => 'Left', 'right' => 'Right']],
                    $ctaLabel, $ctaUrl,
                ],
                'example' => ['title' => 'Fabric you can feel', 'body' => 'Ask for a drape video on WhatsApp.', 'image' => '/images/lookbook/lookbook-1.webp', 'image_side' => 'left', 'cta_label' => 'Message us', 'cta_url' => '/contact'],
            ],
            'banner' => [
                'label' => 'Block · Banner',
                'description' => 'A full-width image with a title and optional button on top.',
                'fields' => [$title, ['name' => 'subtitle', 'label' => 'Subtitle', 'kind' => 'text', 'bilingual' => true], $image, $ctaLabel, $ctaUrl],
                'example' => ['title' => 'The Festive Edit', 'subtitle' => 'New pieces for Eid', 'image' => '/images/lookbook/festive-edit.webp', 'cta_label' => 'Shop now', 'cta_url' => '/collections/festive-edit'],
            ],
            'faq_list' => [
                'label' => 'Block · Questions',
                'description' => 'A short list of questions and answers.',
                'fields' => [
                    $title,
                    [
                        'name' => 'items', 'label' => 'Questions', 'kind' => 'list',
                        'fields' => [
                            ['name' => 'q', 'label' => 'Question', 'kind' => 'text', 'bilingual' => true],
                            ['name' => 'a', 'label' => 'Answer', 'kind' => 'textarea', 'bilingual' => true],
                        ],
                    ],
                ],
                'example' => ['title' => 'Wholesale questions', 'items' => [['q' => 'What is the minimum order?', 'a' => '20 pieces per design.']]],
            ],
            'call_to_action' => [
                'label' => 'Block · Call to action',
                'description' => 'A highlighted box with a title, text and one button.',
                'fields' => [$title, $body, $ctaLabel, $ctaUrl],
                'example' => ['title' => 'Need help choosing?', 'body' => 'Our concierge replies within hours.', 'cta_label' => 'Contact us', 'cta_url' => '/contact'],
            ],
        ];
    }

    /**
     * @return SectionType|null
     */
    public static function type(?string $type): ?array
    {
        return $type ? (self::types()[$type] ?? null) : null;
    }

    public static function isBlock(?string $type): bool
    {
        return in_array($type, [...self::BLOCKS, ...self::HOME_BLOCKS], true);
    }

    public static function isSystemPage(string $slug): bool
    {
        return array_key_exists($slug, self::SYSTEM_PAGES) || str_starts_with($slug, 'policy-');
    }

    /**
     * Section types an editor may add to a page.
     *
     * @return list<string>
     */
    public static function allowedTypes(?string $slug): array
    {
        $slug = (string) $slug;

        if (str_starts_with($slug, 'policy-')) {
            return ['body'];
        }

        if ($slug === 'home') {
            return [
                'hero',
                ...self::HOME_BLOCKS,
                'home_categories',
                'lookbook',
                ...self::BLOCKS,
            ];
        }

        if (array_key_exists($slug, self::SYSTEM_PAGES)) {
            return [
                ...self::SYSTEM_PAGES[$slug],
                ...(in_array($slug, self::PAGES_WITH_BLOCKS, true) ? self::BLOCKS : []),
            ];
        }

        return [...self::BLOCKS, ...self::HOME_BLOCKS];
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(?string $slug): array
    {
        return collect(self::allowedTypes($slug))
            ->mapWithKeys(fn (string $type): array => [$type => self::types()[$type]['label']])
            ->all();
    }

    /**
     * Page-specific sections are stored under their own key; blocks get a unique key so a page can hold several.
     */
    public static function keyFor(string $type): string
    {
        return self::isBlock($type) ? $type.'-'.Str::lower(Str::random(6)) : $type;
    }

    /**
     * Parse JSON and report the line of the first syntax error.
     *
     * @return array{data: array<string, mixed>|null, error: string|null}
     */
    public static function parseJson(string $json): array
    {
        $json = trim($json);
        if ($json === '') {
            return ['data' => null, 'error' => 'The JSON box is empty.'];
        }

        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return ['data' => null, 'error' => self::locateSyntaxError($json) ?? 'The JSON is not valid: '.$exception->getMessage()];
        }

        if (! is_array($data) || array_is_list($data)) {
            return ['data' => null, 'error' => 'The JSON must be an object in curly braces { ... }, not a list or a single value.'];
        }

        return ['data' => $data, 'error' => null];
    }

    /**
     * Check content against the section's fields. Returns readable problems; empty means it is safe to save.
     *
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function validate(string $type, array $content): array
    {
        $definition = self::type($type);
        if (! $definition) {
            return ["\"{$type}\" is not a section the site knows."];
        }

        return self::validateFields($definition['fields'], $content, '');
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    protected static function validateFields(array $fields, array $content, string $path): array
    {
        $problems = [];
        $known = [];

        foreach ($fields as $field) {
            $known[] = $field['name'];
            if ($field['bilingual'] ?? false) {
                $known[] = $field['name'].'_bn';
            }
        }

        foreach ($content as $key => $value) {
            $where = $path.$key;

            if (! in_array($key, $known, true)) {
                $problems[] = "\"{$where}\" is not a field of this section. Allowed: ".implode(', ', $known).'.';

                continue;
            }

            $field = collect($fields)->first(fn (array $field): bool => $field['name'] === preg_replace('/_bn$/', '', (string) $key) || $field['name'] === $key);
            $kind = $field['kind'] ?? 'text';

            if ($value === null) {
                continue;
            }

            $problem = match ($kind) {
                'list' => is_array($value) && array_is_list($value) ? null : "\"{$where}\" must be a list in square brackets [ ... ].",
                'toggle' => is_bool($value) ? null : "\"{$where}\" must be true or false.",
                'number' => is_int($value) || is_float($value) ? null : "\"{$where}\" must be a number.",
                'select' => in_array($value, array_keys($field['options'] ?? []), true) ? null : "\"{$where}\" must be one of: ".implode(', ', array_keys($field['options'] ?? [])).'.',
                'link' => is_string($value) && ($value === '' || str_starts_with($value, '/') || str_starts_with($value, 'https://') || str_starts_with($value, 'http://') || str_starts_with($value, '#'))
                    ? null : "\"{$where}\" must be a link starting with / or https://.",
                default => is_string($value) ? null : "\"{$where}\" must be text in double quotes.",
            };

            if ($problem) {
                $problems[] = $problem;

                continue;
            }

            if ($kind === 'list') {
                foreach ($value as $index => $row) {
                    if (! is_array($row) || array_is_list($row)) {
                        $problems[] = "\"{$where}\" row ".($index + 1).' must be an object { ... }.';

                        continue;
                    }

                    array_push($problems, ...self::validateFields($field['fields'] ?? [], $row, $where.'['.($index + 1).'].'));
                }
            }
        }

        return $problems;
    }

    /**
     * Walk the JSON text to find where it first breaks, so the editor gets a line number.
     */
    protected static function locateSyntaxError(string $json): ?string
    {
        $length = strlen($json);
        $position = 0;
        $stack = [];
        $expectValue = true;

        $lineAt = fn (int $offset): int => substr_count(substr($json, 0, $offset), "\n") + 1;

        while ($position < $length) {
            $char = $json[$position];

            if (ctype_space($char)) {
                $position++;

                continue;
            }

            if ($char === '"') {
                if (! $expectValue) {
                    return 'Line '.$lineAt($position).': a comma is missing before this line.';
                }
                $end = $position + 1;
                while ($end < $length && $json[$end] !== '"') {
                    if ($json[$end] === '\\') {
                        $end++;
                    } elseif ($json[$end] === "\n") {
                        return 'Line '.$lineAt($end).': text in quotes cannot run onto a new line. Close the quote or use \\n.';
                    }
                    $end++;
                }
                if ($end >= $length) {
                    return 'Line '.$lineAt($position).': a quote is opened but never closed.';
                }
                $position = $end + 1;
                $expectValue = false;

                continue;
            }

            if ($char === "'") {
                return 'Line '.$lineAt($position).': use double quotes " instead of single quotes \'.';
            }

            if ($char === '{' || $char === '[') {
                $stack[] = $char;
                $position++;
                $expectValue = true;

                continue;
            }

            if ($char === '}' || $char === ']') {
                $open = array_pop($stack);
                if ($open === null || ($open === '{') !== ($char === '}')) {
                    return 'Line '.$lineAt($position).": unexpected {$char} — a bracket does not match.";
                }
                $before = rtrim(substr($json, 0, $position));
                if (str_ends_with($before, ',')) {
                    return 'Line '.$lineAt(strlen($before) - 1).": remove the comma before {$char}.";
                }
                $position++;
                $expectValue = false;

                continue;
            }

            if ($char === ',') {
                if ($expectValue) {
                    return 'Line '.$lineAt($position).': there is a comma with nothing before it.';
                }
                $position++;
                $expectValue = true;

                continue;
            }

            if ($char === ':') {
                $position++;
                $expectValue = true;

                continue;
            }

            if (preg_match('/\G(-?\d+(\.\d+)?([eE][+-]?\d+)?|true|false|null)/', $json, $match, 0, $position)) {
                if (! $expectValue) {
                    return 'Line '.$lineAt($position).': a comma is missing before this value.';
                }
                $position += strlen($match[0]);
                $expectValue = false;

                continue;
            }

            if (! $expectValue || ctype_alpha($char)) {
                return 'Line '.$lineAt($position).': unexpected text. Field names and text must be in double quotes, separated by commas.';
            }

            return 'Line '.$lineAt($position).": unexpected character {$char}.";
        }

        if ($stack !== []) {
            return 'The JSON ends before every { or [ is closed.';
        }

        return null;
    }
}

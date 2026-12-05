<?php

namespace Database\Seeders;

use App\Http\Controllers\SeoController;
use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Category;
use App\Models\Collection;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\SizeChart;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\Tag;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds demo rows for every admin feature so staff can click through Catalog,
 * Sales, Customers, Content, SEO, and System with realistic dummy data + images.
 */
class DemoOpsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->seedStaff();
        $customers = $this->seedCustomers();
        $this->seedCategoryMedia();
        $this->seedSizeCharts();
        $products = Product::query()->published()->get();
        $this->seedCollections($products);
        $this->seedProductMerchandising($products, $admin);
        $this->seedCoupons();
        $this->seedCustomerProfiles($customers, $products);
        $this->seedOrders($customers, $products, $admin);
        $this->seedInbox();
        $this->seedRedirects();
        $this->seedCmsPages();
        $this->seedSettings();

        ActivityLog::record('demo.seeded', null, [
            'staff' => ['admin@latafa.com', 'orders@latafa.com', 'content@latafa.com'],
            'customers' => $customers->pluck('email')->all(),
            'note' => 'Full admin feature demo dataset',
        ]);
    }

    private function seedStaff(): User
    {
        $admin = User::query()->where('email', 'admin@latafa.com')->first()
            ?? User::query()->updateOrCreate(
                ['email' => 'admin@latafa.com'],
                ['name' => 'Latafa Admin', 'password' => Hash::make('password'), 'role' => 'super_admin', 'phone' => '01700000000']
            );

        User::query()->updateOrCreate(
            ['email' => 'orders@latafa.com'],
            ['name' => 'Order Manager', 'password' => Hash::make('password'), 'role' => 'order_manager', 'phone' => '01710000001']
        );

        User::query()->updateOrCreate(
            ['email' => 'content@latafa.com'],
            ['name' => 'Content Editor', 'password' => Hash::make('password'), 'role' => 'content_editor', 'phone' => '01710000002']
        );

        return $admin;
    }

    /**
     * @return SupportCollection<int, User>
     */
    private function seedCustomers(): SupportCollection
    {
        return collect([
            ['name' => 'Ayesha Rahman', 'email' => 'ayesha@example.com', 'phone' => '01711112222'],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat@example.com', 'phone' => '01822223333'],
            ['name' => 'Farhana Islam', 'email' => 'farhana@example.com', 'phone' => '01933334444'],
            ['name' => 'Sadia Chowdhury', 'email' => 'sadia@example.com', 'phone' => '01644445555'],
        ])->map(fn (array $row): User => User::query()->updateOrCreate(
            ['email' => $row['email']],
            [...$row, 'password' => Hash::make('password'), 'role' => null]
        ));
    }

    private function seedCategoryMedia(): void
    {
        Category::query()->each(function (Category $category): void {
            $map = [
                'unstitched-lawn' => 'unstitched-lawn.webp',
                'chiffon-luxe' => 'chiffon-luxe.webp',
                'ready-to-wear' => 'ready-to-wear.webp',
                'festive-edit' => 'festive-edit.webp',
            ];
            $file = $map[$category->slug] ?? 'hero.webp';
            $category->update([
                'image' => '/images/lookbook/'.$file,
                'banner_image' => '/images/lookbook/'.$file,
                'og_image' => '/images/lookbook/'.$file,
                'meta_title' => $category->name.' | Latafa',
                'meta_description' => 'Shop '.$category->name.' at Latafa. Bangladesh-designed ethnic and festive fashion.',
                'name_bn' => $category->name,
                'description_bn' => $category->description,
                'collection_settings' => [
                    'default_sort' => 'newest',
                    'filters' => ['price', 'fabric', 'stitching', 'size', 'tag'],
                    'promo_text' => 'Complimentary fabric video on request',
                    'promo_url' => '/contact',
                    'empty_state' => 'This edit is being refreshed. Browse bestsellers meanwhile.',
                ],
            ]);
        });
    }

    private function seedSizeCharts(): void
    {
        SizeChart::query()->updateOrCreate(
            ['name' => 'Kids / Petite'],
            [
                'unit' => 'inch',
                'is_active' => true,
                'rows' => [
                    ['size' => 'XS', 'chest' => 30, 'waist' => 24, 'hip' => 32, 'kameez' => 34, 'sleeve' => 16, 'trouser' => 35],
                    ['size' => 'S', 'chest' => 32, 'waist' => 26, 'hip' => 34, 'kameez' => 35, 'sleeve' => 17, 'trouser' => 36],
                ],
            ]
        );
    }

    /**
     * @param  EloquentCollection<int, Product>  $products
     */
    private function seedCollections(EloquentCollection $products): void
    {
        $festive = Collection::query()->updateOrCreate(
            ['slug' => 'eid-moonlight'],
            [
                'name' => 'Eid Moonlight',
                'description' => 'Festive chiffon and tissue for evening gatherings.',
                'hero_image' => '/images/lookbook/festive-edit.webp',
                'is_published' => true,
                'starts_at' => now()->subDays(7),
                'ends_at' => now()->addDays(30),
                'meta_title' => 'Eid Moonlight Edit',
                'meta_description' => 'Latafa festive edit for Eid.',
            ]
        );

        $summer = Collection::query()->updateOrCreate(
            ['slug' => 'dhaka-summer-lawn'],
            [
                'name' => 'Dhaka Summer Lawn',
                'description' => 'Breathable lawn for humid days.',
                'hero_image' => '/images/lookbook/unstitched-lawn.webp',
                'is_published' => true,
                'meta_title' => 'Dhaka Summer Lawn',
            ]
        );

        if ($products->isEmpty()) {
            return;
        }

        $festiveCategoryIds = Category::query()->whereIn('slug', ['festive-edit', 'chiffon-luxe'])->pluck('id');
        $festive->products()->sync(
            $products->whereIn('category_id', $festiveCategoryIds)
                ->take(4)
                ->values()
                ->mapWithKeys(fn (Product $product, int $index): array => [
                    $product->getKey() => ['sort_order' => $index + 1],
                ])
                ->all()
        );

        $lawnCategoryId = Category::query()->where('slug', 'unstitched-lawn')->value('id');
        $summer->products()->sync(
            $products->where('category_id', $lawnCategoryId)
                ->take(3)
                ->values()
                ->mapWithKeys(fn (Product $product, int $index): array => [
                    $product->getKey() => ['sort_order' => $index + 1],
                ])
                ->all()
        );
    }

    /**
     * @param  EloquentCollection<int, Product>  $products
     */
    private function seedProductMerchandising(EloquentCollection $products, User $admin): void
    {
        $newIn = Tag::query()->where('slug', 'new-in')->first();
        $bestseller = Tag::query()->where('slug', 'bestseller')->first()
            ?? Tag::query()->updateOrCreate(['slug' => 'bestseller'], ['name' => 'Bestseller']);

        $products->take(4)->each(function (Product $product) use ($newIn, $bestseller, $products): void {
            if ($newIn) {
                $product->tags()->syncWithoutDetaching([(int) $newIn->getKey()]);
            }
            $product->tags()->syncWithoutDetaching([(int) $bestseller->getKey()]);
            $related = $products->where('id', '!=', $product->getKey())->random(min(2, max(1, $products->count() - 1)));
            $product->relatedProducts()->sync($related->modelKeys());
            $product->update([
                'is_featured' => true,
                'is_bestseller' => true,
                'compare_at_bdt' => (int) round($product->price_bdt * 1.15),
                'og_image' => $product->primary_image,
                'meta_title' => $product->name.' | Latafa',
                'meta_description' => Str::limit(strip_tags((string) $product->description), 140),
                'primary_image_alt' => $product->name.' — Latafa ethnic wear',
            ]);
        });

        $low = $products->first();
        if ($low instanceof Product) {
            $low->update(['stock_qty' => 3, 'low_stock_threshold' => 5, 'track_inventory' => true]);
            StockMovement::query()->create([
                'product_id' => $low->getKey(),
                'delta' => -2,
                'type' => 'adjustment',
                'reason' => 'Demo low-stock sample',
                'user_id' => $admin->getKey(),
            ]);
        }

        $oos = $products->skip(1)->first();
        if ($oos instanceof Product) {
            $oos->update(['stock_qty' => 0, 'in_stock' => false, 'track_inventory' => true]);
            StockAlert::query()->updateOrCreate(
                ['product_id' => $oos->getKey(), 'email' => 'ayesha@example.com'],
                ['name' => 'Ayesha Rahman', 'phone' => '01711112222', 'notified' => false]
            );
            StockAlert::query()->updateOrCreate(
                ['product_id' => $oos->getKey(), 'email' => 'nusrat@example.com'],
                ['name' => 'Nusrat Jahan', 'phone' => '01822223333', 'notified' => false, 'locale' => 'en']
            );
        }
    }

    private function seedCoupons(): void
    {
        Coupon::query()->updateOrCreate(['code' => 'LATAFA10'], [
            'type' => 'percent', 'value' => 10, 'min_subtotal' => 0, 'is_active' => true,
        ]);
        Coupon::query()->updateOrCreate(['code' => 'EID500'], [
            'type' => 'fixed', 'value' => 500, 'min_subtotal' => 3000, 'max_uses' => 100, 'is_active' => true,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);
        Coupon::query()->updateOrCreate(['code' => 'EXPIRED'], [
            'type' => 'percent', 'value' => 20, 'min_subtotal' => 0, 'is_active' => false,
            'ends_at' => now()->subDays(10),
        ]);
    }

    /**
     * @param  SupportCollection<int, User>  $customers
     * @param  EloquentCollection<int, Product>  $products
     */
    private function seedCustomerProfiles(SupportCollection $customers, EloquentCollection $products): void
    {
        foreach ($customers as $i => $customer) {
            Address::query()->updateOrCreate(
                ['user_id' => $customer->getKey(), 'label' => 'Home'],
                [
                    'recipient_name' => $customer->name,
                    'phone' => $customer->phone,
                    'district' => $i % 2 === 0 ? 'Dhaka Metro - Gulshan / Banani / Baridhara' : 'Chattogram',
                    'is_dhaka_metro' => $i % 2 === 0,
                    'address' => 'House '.($i + 12).', Road '.($i + 3),
                    'is_default' => true,
                ]
            );

            Measurement::query()->updateOrCreate(
                ['user_id' => $customer->getKey()],
                [
                    'profile_name' => 'Primary',
                    'chest' => 34 + $i,
                    'waist' => 28 + $i,
                    'hip' => 36 + $i,
                    'kameez_length' => 37,
                    'sleeve_length' => 18.5,
                    'shoulder' => 14,
                    'armhole' => 16,
                    'trouser_length' => 38,
                    'unit' => 'inch',
                ]
            );

            if ($products->isNotEmpty()) {
                /** @var Product $wishlistProduct */
                $wishlistProduct = $products[$i % $products->count()];
                Wishlist::query()->updateOrCreate(
                    ['user_id' => $customer->getKey(), 'product_id' => $wishlistProduct->getKey()]
                );
            }
        }
    }

    /**
     * @param  SupportCollection<int, User>  $customers
     * @param  EloquentCollection<int, Product>  $products
     */
    private function seedOrders(SupportCollection $customers, EloquentCollection $products, User $admin): void
    {
        $statuses = [
            'pending_confirmation', 'processing', 'quality_checked', 'shipped', 'delivered', 'cancelled',
        ];

        foreach ($statuses as $index => $status) {
            /** @var User $customer */
            $customer = $customers[$index % $customers->count()];
            /** @var Product|null $product */
            $product = $products->isNotEmpty()
                ? $products[$index % $products->count()]
                : null;

            if (! $product instanceof Product) {
                continue;
            }

            $subtotal = $product->price_bdt;
            $shipping = $index % 2 === 0 ? 80 : 150;
            $order = Order::query()->updateOrCreate(
                ['number' => 'LTF-DEMO-'.(1001 + $index)],
                [
                    'user_id' => $customer->getKey(),
                    'customer_name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'district' => $index % 2 === 0 ? 'Dhaka Metro - Dhanmondi / Mohammadpur' : 'Sylhet',
                    'is_dhaka_metro' => $index % 2 === 0,
                    'address' => 'Demo address '.$index,
                    'payment_method' => $index === 0 ? 'cod' : ['cod', 'bkash', 'nagad', 'card'][$index % 4],
                    'payment_status' => in_array($status, ['delivered', 'shipped'], true) ? 'paid' : 'unpaid',
                    'payment_reference' => $status === 'delivered' ? 'TRX-DEMO-'.$index : null,
                    'promo_code' => $index === 1 ? 'LATAFA10' : null,
                    'subtotal_bdt' => $subtotal,
                    'shipping_bdt' => $shipping,
                    'discount_bdt' => $index === 1 ? (int) round($subtotal * 0.1) : 0,
                    'total_bdt' => max(0, $subtotal + $shipping - ($index === 1 ? (int) round($subtotal * 0.1) : 0)),
                    'advance_bdt' => in_array($status, ['delivered', 'shipped'], true)
                        ? max(0, $subtotal + $shipping - ($index === 1 ? (int) round($subtotal * 0.1) : 0))
                        : (int) round(($subtotal + $shipping) * 0.3),
                    'status' => $status,
                    'courier_name' => in_array($status, ['shipped', 'delivered'], true) ? 'Pathao Parcel' : null,
                    'courier_tracking_number' => in_array($status, ['shipped', 'delivered'], true) ? 'PTH'.$index.'9988' : null,
                    'courier_tracking_url' => in_array($status, ['shipped', 'delivered'], true) ? 'https://example.com/track/PTH'.$index : null,
                    'quality_checked_at' => in_array($status, ['quality_checked', 'shipped', 'delivered'], true) ? now()->subDays(2) : null,
                    'handed_to_courier_at' => in_array($status, ['shipped', 'delivered'], true) ? now()->subDay() : null,
                    'delivered_at' => $status === 'delivered' ? now() : null,
                    'staff_notes' => 'Demo order for '.$status,
                    'created_at' => now()->subDays(6 - $index),
                ]
            );

            OrderItem::query()->updateOrCreate(
                ['order_id' => $order->getKey(), 'product_id' => $product->getKey()],
                [
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'image' => $product->primary_image,
                    'stitching' => $product->is_stitched_available && $index % 2 === 1 ? 'stitched' : 'unstitched',
                    'size' => $product->is_stitched_available && $index % 2 === 1 ? 'M' : null,
                    'unit_price_bdt' => $product->price_bdt,
                    'quantity' => 1,
                ]
            );

            ActivityLog::query()->create([
                'user_id' => $admin->getKey(),
                'action' => 'order.seeded',
                'subject_type' => Order::class,
                'subject_id' => $order->getKey(),
                'properties' => ['status' => $status],
            ]);
        }

        $shipped = Order::query()->where('number', 'LTF-DEMO-1004')->first();
        if ($shipped) {
            ReturnRequest::query()->updateOrCreate(
                ['order_id' => $shipped->getKey()],
                [
                    'type' => 'return',
                    'reason' => 'Demo return — size issue',
                    'status' => 'pending',
                    'admin_notes' => null,
                ]
            );
        }
    }

    private function seedInbox(): void
    {
        ContactMessage::query()->updateOrCreate(
            ['contact' => '01711112222', 'message' => 'Can I get a fabric video for Noor Garden Lawn?'],
            ['name' => 'Ayesha Rahman', 'order_id' => null, 'status' => 'new']
        );
        ContactMessage::query()->updateOrCreate(
            ['contact' => 'hello@example.com', 'message' => 'Where is my order LTF-DEMO-1004?'],
            ['name' => 'Nusrat Jahan', 'order_id' => 'LTF-DEMO-1004', 'status' => 'open']
        );
        ContactMessage::query()->updateOrCreate(
            ['contact' => '01933334444', 'message' => 'Do you stitch gharara with custom length?'],
            ['name' => 'Farhana Islam', 'status' => 'closed']
        );
        ContactMessage::query()->updateOrCreate(
            ['contact' => 'buyer@boutique.example', 'message' => 'We run a boutique in Chattogram and want 40 pieces of lawn per month.'],
            ['name' => 'Sadia Boutique', 'type' => ContactMessage::TYPE_WHOLESALE, 'status' => 'new']
        );
    }

    private function seedRedirects(): void
    {
        Redirect::query()->updateOrCreate(
            ['from_path' => '/old-lawn'],
            ['to_path' => '/collections/unstitched-lawn', 'status_code' => 301]
        );
        Redirect::query()->updateOrCreate(
            ['from_path' => '/shop'],
            ['to_path' => '/', 'status_code' => 302]
        );
    }

    private function seedCmsPages(): void
    {
        $about = Page::findBySlug('about');
        if ($about) {
            PageSection::query()->updateOrCreate(
                ['page_id' => $about->getKey(), 'key' => 'block_edit'],
                ['content' => [
                    'eyebrow' => 'The Edit',
                    'title' => 'Designed for Bangladesh, sourced with intention',
                    'body' => 'From breathable lawn for Dhaka summers to festive chiffon for celebrations.',
                    'image' => '/images/lookbook/chiffon-luxe.webp',
                ]]
            );
            PageSection::query()->updateOrCreate(
                ['page_id' => $about->getKey(), 'key' => 'block_craft'],
                ['content' => [
                    'eyebrow' => 'Craftsmanship & Fabric',
                    'title' => 'Verified before it leaves us',
                    'body' => 'Colour fidelity, stitch integrity, and finish checked before dispatch.',
                    'image' => '/images/lookbook/lookbook-1.webp',
                ]]
            );
            PageSection::query()->updateOrCreate(
                ['page_id' => $about->getKey(), 'key' => 'cta'],
                ['content' => [
                    'title' => 'An atelier you can message',
                    'body' => 'Prefer a fabric drape video before you buy? WhatsApp concierge is ready.',
                    'cta_label' => 'Meet Concierge',
                    'cta_url' => '/contact',
                ]]
            );
        }

        $sizeGuide = Page::findBySlug('size-guide');
        if ($sizeGuide) {
            PageSection::query()->updateOrCreate(
                ['page_id' => $sizeGuide->getKey(), 'key' => 'intro'],
                ['content' => [
                    'eyebrow' => 'Atelier Fit',
                    'title' => 'Size Guide & Custom Stitching',
                    'body' => 'Use our standard chart or save custom measurements for atelier stitching.',
                ]]
            );
        }
    }

    private function seedSettings(): void
    {
        Setting::setMany('general', [
            'brand_name' => 'Latafa',
            'announcement_enabled' => true,
            'whatsapp' => '8801700000000',
            'phone' => '+880 9611-900000',
            'email' => 'hello@latafa.com',
            'hours' => 'Sat–Thu · 11:00 AM – 7:00 PM',
            'instagram' => 'https://instagram.com/latafa',
            'facebook' => 'https://facebook.com/latafa',
            'copyright' => '© '.date('Y').' Latafa. All rights reserved.',
            'logo' => '/images/lookbook/hero.webp',
            'favicon' => '/images/lookbook/hero.webp',
            'maintenance' => false,
            'menus' => [
                ['label' => 'Size Guide', 'url' => '/size-guide', 'location' => 'footer'],
                ['label' => 'FAQ', 'url' => '/faq', 'location' => 'footer'],
                ['label' => 'Track Order', 'url' => '/track-order', 'location' => 'footer'],
                ['label' => 'About', 'url' => '/about', 'location' => 'footer'],
                ['label' => 'Contact', 'url' => '/contact', 'location' => 'footer'],
                ['label' => 'Wholesale', 'url' => '/wholesale', 'location' => 'footer'],
                ['label' => 'Eid Moonlight', 'url' => '/edits/eid-moonlight', 'location' => 'header'],
            ],
            'announcement' => 'Design, fabric, and fair price in balance',
        ]);

        Setting::setMany('seo', [
            'default_og' => '/images/lookbook/hero.webp',
            'default_meta_title' => 'Premium ethnic and festive fashion for women',
            'default_meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
            'default_meta_description' => 'Latafa is a Bangladesh-designed ethnic and festive fashion brand for women. Design, fabric quality, and fair price in balance.',
            'default_meta_description_bn' => 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন ব্র্যান্ড। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।',
            'organization_name' => 'Latafa',
            'pixel_id' => '3183949858469659',
            'capi_token' => '',
            'capi_test_code' => 'TEST12345',
            'catalog_feed_enabled' => true,
            'robots' => SeoController::defaultRobots(),
            'google_site_verification' => '',
            'bing_site_verification' => '',
            'head_scripts' => '',
            'body_scripts' => '',
            'boost_domain_verified' => true,
            'boost_pixel_installed' => true,
            'boost_catalog_connected' => false,
            'boost_capi_tested' => false,
        ]);

        Setting::setMany('sitemap', [
            'urls_per_file' => 5000,
            'feed_description_limit' => 5000,
            'include_static' => true,
            'include_categories' => true,
            'include_products' => true,
            'include_collections' => true,
            'include_policies' => true,
        ]);

        Setting::setMany('auth', [
            'google_login' => true,
            'facebook_login' => true,
        ]);
    }
}

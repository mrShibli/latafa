<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Local-only volume data so every admin list has several pages.
 * Run with: php artisan db:seed --class=BulkDemoSeeder
 */
class BulkDemoSeeder extends Seeder
{
    public const ROWS = 65;

    public function run(InventoryService $inventory): void
    {
        $templates = Product::query()->published()->get();

        if ($templates->isEmpty()) {
            $this->command?->warn('Run the main seeder first.');

            return;
        }

        $customers = collect(range(1, self::ROWS))->map(fn (int $index): User => User::query()->firstOrCreate(
            ['email' => "bulk.customer{$index}@example.com"],
            [
                'name' => fake()->name('female'),
                'phone' => '017'.str_pad((string) (20000000 + $index), 8, '0', STR_PAD_LEFT),
                'password' => Hash::make('password'),
                'role' => null,
            ]
        ));

        $products = collect(range(1, self::ROWS))->map(function (int $index) use ($templates, $inventory): Product {
            $sku = 'LTF-BULK-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $existing = Product::query()->where('sku', $sku)->first();
            if ($existing) {
                return $existing;
            }

            /** @var Product $template */
            $template = $templates[$index % $templates->count()];
            $product = $template->replicate(['catalog_pdf']);
            $product->fill([
                'name' => $template->name.' '.$index,
                'slug' => Str::slug($template->name.' bulk '.$index),
                'sku' => $sku,
                'stock_qty' => 0,
                'track_inventory' => true,
                'cost_bdt' => (int) round($template->price_bdt * 0.55),
            ]);
            $product->save();

            if ($index % 7 !== 0) {
                $inventory->stockIn($product, fake()->numberBetween(1, 25), $product->cost_bdt, 'Bulk demo opening stock');
            }

            return $product;
        });

        $statuses = ['pending_confirmation', 'processing', 'quality_checked', 'shipped', 'delivered', 'cancelled'];

        foreach (range(1, self::ROWS) as $index) {
            $number = 'LTF-BULK-'.(5000 + $index);
            if (Order::query()->where('number', $number)->exists()) {
                continue;
            }

            /** @var User $customer */
            $customer = $customers[$index - 1];
            /** @var Product $product */
            $product = $products[$index - 1];
            $status = $statuses[$index % count($statuses)];
            $isDhaka = $index % 2 === 0;
            $shipping = $isDhaka ? 80 : 150;

            $order = Order::query()->create([
                'number' => $number,
                'user_id' => $customer->getKey(),
                'customer_name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'district' => $isDhaka ? 'Dhaka' : 'Chattogram',
                'is_dhaka_metro' => $isDhaka,
                'address' => fake()->streetAddress(),
                'payment_method' => 'cod',
                'payment_status' => $status === 'delivered' ? 'paid' : 'unpaid',
                'subtotal_bdt' => $product->price_bdt,
                'shipping_bdt' => $shipping,
                'discount_bdt' => 0,
                'total_bdt' => $product->price_bdt + $shipping,
                'status' => $status,
                'stock_deducted_at' => now(),
                'stock_released_at' => $status === 'cancelled' ? now() : null,
                'delivered_at' => $status === 'delivered' ? now() : null,
            ]);
            $order->forceFill(['created_at' => now()->subDays($index % 40)->subHours($index)])->save();

            $order->items()->create([
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'product_slug' => $product->slug,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
                'unit_price_bdt' => $product->price_bdt,
                'quantity' => 1,
            ]);

            ContactMessage::query()->create([
                'name' => $customer->name,
                'contact' => $index % 3 === 0 ? (string) $customer->phone : (string) $customer->email,
                'message' => fake()->sentence(14),
                'status' => ['new', 'open', 'closed'][$index % 3],
            ]);

            StockAlert::query()->firstOrCreate(
                ['product_id' => $product->getKey(), 'phone' => $customer->phone],
                ['email' => $index % 2 === 0 ? $customer->email : null, 'notified' => false]
            );

            ActivityLog::record('demo.bulk_seeded', $order, ['index' => $index]);
        }
    }
}

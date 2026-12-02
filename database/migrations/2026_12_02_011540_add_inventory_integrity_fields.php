<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('stock_deducted_at')->nullable()->after('status');
            $table->timestamp('stock_released_at')->nullable()->after('stock_deducted_at');
            $table->timestamp('coupon_released_at')->nullable()->after('promo_code');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('restocked_qty')->default(0)->after('quantity');
            $table->unsignedInteger('damaged_qty')->default(0)->after('restocked_qty');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->integer('balance_after')->nullable()->after('delta');
            $table->unsignedInteger('unit_cost_bdt')->nullable()->after('balance_after');
            $table->string('reference', 120)->nullable()->after('reason');
            $table->index(['product_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::create('sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();
        });

        // Orders placed before this migration already deducted stock at checkout.
        DB::table('orders')->whereNull('stock_deducted_at')->update(['stock_deducted_at' => DB::raw('created_at')]);
        DB::table('orders')->whereIn('status', ['cancelled', 'returned'])->update(['stock_released_at' => DB::raw('updated_at')]);

        $highest = DB::table('orders')->pluck('number')
            ->map(fn (string $number): int => preg_match('/^LTF-(\d+)$/', $number, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;
        $fromIds = (int) (DB::table('orders')->max('id') ?? 0) + 1047;

        DB::table('sequences')->insert([
            'name' => 'order_number',
            'value' => max($highest, $fromIds),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sequences');

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'created_at']);
            $table->dropIndex(['type', 'created_at']);
            $table->dropColumn(['balance_after', 'unit_cost_bdt', 'reference']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['restocked_qty', 'damaged_qty']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['stock_deducted_at', 'stock_released_at', 'coupon_released_at']);
        });
    }
};

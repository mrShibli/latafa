<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('customer_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('district');
            $table->boolean('is_dhaka_metro')->default(false);
            $table->text('address');
            $table->text('delivery_note')->nullable();
            $table->string('payment_method')->default('cod');
            $table->string('promo_code')->nullable();
            $table->unsignedInteger('subtotal_bdt');
            $table->unsignedInteger('shipping_bdt');
            $table->unsignedInteger('discount_bdt')->default(0);
            $table->unsignedInteger('total_bdt');
            $table->string('status')->default('processing');
            $table->timestamp('quality_checked_at')->nullable();
            $table->timestamp('handed_to_courier_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('courier_tracking_url')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('product_slug')->nullable();
            $table->string('image')->nullable();
            $table->string('stitching')->default('unstitched');
            $table->string('size')->nullable();
            $table->unsignedInteger('unit_price_bdt');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};

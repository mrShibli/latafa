<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->nullable()->after('password'); // super_admin, order_manager, content_editor, or null for customer
            $table->string('google_id')->nullable()->unique()->after('role');
            $table->string('facebook_id')->nullable()->unique()->after('google_id');
            $table->text('admin_notes')->nullable()->after('facebook_id');
            $table->boolean('cod_blocked')->default(false)->after('admin_notes');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
            $table->string('banner_image')->nullable()->after('image');
            $table->boolean('is_active')->default(true)->after('sort_order');
            $table->boolean('show_in_nav')->default(true)->after('is_active');
            $table->boolean('show_on_home')->default(true)->after('show_in_nav');
            $table->json('collection_settings')->nullable()->after('show_on_home');
            $table->string('meta_title')->nullable()->after('collection_settings');
            $table->text('meta_description')->nullable()->after('meta_title');
            $table->string('og_image')->nullable()->after('meta_description');
        });

        Schema::create('fabrics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('size_charts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit')->default('inch');
            $table->json('rows')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('hero_image')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('fabric_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->foreignId('size_chart_id')->nullable()->after('fabric_id')->constrained()->nullOnDelete();
            $table->string('status')->default('published')->after('sku');
            $table->boolean('is_featured')->default(false)->after('status');
            $table->boolean('is_bestseller')->default(false)->after('is_featured');
            $table->boolean('is_new')->default(false)->after('is_bestseller');
            $table->unsignedInteger('compare_at_bdt')->nullable()->after('price_bdt');
            $table->boolean('is_unstitched_available')->default(true)->after('is_stitched_available');
            $table->unsignedInteger('stock_qty')->default(0)->after('in_stock');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('stock_qty');
            $table->boolean('track_inventory')->default(true)->after('low_stock_threshold');
            $table->json('enabled_sizes')->nullable()->after('track_inventory');
            $table->string('video_url')->nullable()->after('gallery');
            $table->string('meta_title')->nullable()->after('measurements');
            $table->text('meta_description')->nullable()->after('meta_title');
            $table->string('og_image')->nullable()->after('meta_description');
            $table->timestamp('published_at')->nullable()->after('og_image');
            $table->softDeletes();
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'tag_id']);
        });

        Schema::create('collection_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['collection_id', 'product_id']);
        });

        Schema::create('product_related', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $table->unique(['product_id', 'related_product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('delta');
            $table->string('type');
            $table->string('reason')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status')->default('unpaid')->after('payment_method');
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->string('courier_name')->nullable()->after('courier_tracking_url');
            $table->string('courier_tracking_number')->nullable()->after('courier_name');
            $table->text('staff_notes')->nullable()->after('courier_tracking_number');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->default('percent'); // percent|fixed
            $table->unsignedInteger('value');
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('return'); // return|exchange
            $table->string('reason')->nullable();
            $table->string('status')->default('pending');
            $table->json('items')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact');
            $table->string('order_id')->nullable();
            $table->text('message');
            $table->string('status')->default('new');
            $table->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->boolean('is_published')->default(true);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->timestamps();
        });

        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('content')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['page_id', 'key']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key');
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['group', 'key']);
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('page_sections');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('coupons');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'payment_reference', 'courier_name', 'courier_tracking_number', 'staff_notes']);
        });
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('product_related');
        Schema::dropIfExists('collection_product');
        Schema::dropIfExists('product_tag');
        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('fabric_id');
            $table->dropConstrainedForeignId('size_chart_id');
            $table->dropColumn([
                'status', 'is_featured', 'is_bestseller', 'is_new', 'compare_at_bdt',
                'is_unstitched_available', 'stock_qty', 'low_stock_threshold', 'track_inventory',
                'enabled_sizes', 'video_url', 'meta_title', 'meta_description', 'og_image', 'published_at',
            ]);
        });
        Schema::dropIfExists('collections');
        Schema::dropIfExists('size_charts');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('fabrics');
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'image', 'banner_image', 'is_active', 'show_in_nav', 'show_on_home',
                'collection_settings', 'meta_title', 'meta_description', 'og_image',
            ]);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'google_id', 'facebook_id', 'admin_notes', 'cod_blocked']);
        });
    }
};

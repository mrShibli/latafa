<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('fabric');
            $table->string('subtitle')->nullable();
            $table->unsignedInteger('price_bdt');
            $table->unsignedInteger('stitched_price_bdt')->nullable();
            $table->string('sku')->unique();
            $table->boolean('is_stitched_available')->default(false);
            $table->string('primary_image');
            $table->string('hover_image')->nullable();
            $table->json('gallery')->nullable();
            $table->text('description')->nullable();
            $table->text('care')->nullable();
            $table->text('measurements')->nullable();
            $table->boolean('in_stock')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

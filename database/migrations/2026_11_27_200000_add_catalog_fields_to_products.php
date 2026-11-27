<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('primary_image');
            $table->string('catalog_pdf')->nullable()->after('video_url');
            $table->json('catalog_images')->nullable()->after('catalog_pdf');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cover_image', 'catalog_pdf', 'catalog_images']);
        });
    }
};

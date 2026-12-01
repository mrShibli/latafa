<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('name');
            $table->string('subtitle_bn')->nullable()->after('subtitle');
            $table->text('description_bn')->nullable()->after('description');
            $table->text('care_bn')->nullable()->after('care');
            $table->text('measurements_bn')->nullable()->after('measurements');
            $table->string('meta_title_bn')->nullable()->after('meta_title');
            $table->text('meta_description_bn')->nullable()->after('meta_description');
            $table->string('primary_image_alt_bn')->nullable()->after('primary_image_alt');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('name');
            $table->text('description_bn')->nullable()->after('description');
            $table->string('meta_title_bn')->nullable()->after('meta_title');
            $table->text('meta_description_bn')->nullable()->after('meta_description');
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('name');
            $table->text('description_bn')->nullable()->after('description');
            $table->string('meta_title_bn')->nullable()->after('meta_title');
            $table->text('meta_description_bn')->nullable()->after('meta_description');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->string('title_bn')->nullable()->after('title');
            $table->string('meta_title_bn')->nullable()->after('meta_title');
            $table->text('meta_description_bn')->nullable()->after('meta_description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'name_bn', 'subtitle_bn', 'description_bn', 'care_bn', 'measurements_bn',
                'meta_title_bn', 'meta_description_bn', 'primary_image_alt_bn',
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name_bn', 'description_bn', 'meta_title_bn', 'meta_description_bn']);
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn(['name_bn', 'description_bn', 'meta_title_bn', 'meta_description_bn']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['title_bn', 'meta_title_bn', 'meta_description_bn']);
        });
    }
};

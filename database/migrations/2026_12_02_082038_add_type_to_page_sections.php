<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            $table->string('type', 40)->nullable()->after('key');
        });

        $known = ['hero', 'lookbook', 'manifesto', 'block_edit', 'block_craft', 'cta', 'items', 'intro', 'body'];

        DB::table('page_sections')->whereIn('key', $known)->update(['type' => DB::raw('`key`')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};

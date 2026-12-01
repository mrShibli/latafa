<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('advance_bdt')->default(0)->after('total_bdt');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('cost_bdt')->nullable()->after('price_bdt');
            $table->decimal('profit_margin_percent', 8, 2)->nullable()->after('cost_bdt');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('advance_bdt');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cost_bdt', 'profit_margin_percent']);
        });
    }
};

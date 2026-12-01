<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('courier_provider')->nullable()->after('courier_tracking_number');
            $table->string('consignment_id')->nullable()->index()->after('courier_provider');
            $table->string('courier_status')->nullable()->after('consignment_id');
            $table->unsignedInteger('delivery_fee_bdt')->nullable()->after('courier_status');
            $table->json('courier_raw')->nullable()->after('delivery_fee_bdt');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'courier_provider',
                'consignment_id',
                'courier_status',
                'delivery_fee_bdt',
                'courier_raw',
            ]);
        });
    }
};

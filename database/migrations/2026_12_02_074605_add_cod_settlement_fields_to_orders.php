<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('courier_synced_at')->nullable()->after('courier_raw');
            $table->timestamp('cod_settled_at')->nullable()->after('courier_synced_at');
            $table->unsignedInteger('cod_settled_amount_bdt')->nullable()->after('cod_settled_at');
            $table->string('cod_settlement_reference')->nullable()->after('cod_settled_amount_bdt');
            $table->foreignId('cod_settled_by')->nullable()->after('cod_settlement_reference')->constrained('users')->nullOnDelete();
            $table->index(['courier_provider', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['courier_provider', 'status']);
            $table->dropConstrainedForeignId('cod_settled_by');
            $table->dropColumn(['courier_synced_at', 'cod_settled_at', 'cod_settled_amount_bdt', 'cod_settlement_reference']);
        });
    }
};

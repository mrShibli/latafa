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
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('module', 40)->nullable()->after('action');
            $table->string('event', 60)->nullable()->after('module');
            $table->string('description')->nullable()->after('event');
            $table->string('ip_address', 45)->nullable()->after('properties');
            $table->string('user_agent')->nullable()->after('ip_address');
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        DB::table('activity_logs')->orderBy('id')->each(function (object $row): void {
            [$module, $event] = array_pad(explode('.', (string) $row->action, 2), 2, null);

            DB::table('activity_logs')->where('id', $row->id)->update([
                'module' => $module,
                'event' => $event ?? $module,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('activity_log_enabled')->default(true)->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['module', 'created_at']);
            $table->dropIndex(['subject_type', 'subject_id']);
            $table->dropColumn(['module', 'event', 'description', 'ip_address', 'user_agent']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('activity_log_enabled');
        });
    }
};

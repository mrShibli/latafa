<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'categories', 'pages', 'collections'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                if (! Schema::hasColumn($table, 'robots_index')) {
                    $blueprint->boolean('robots_index')->default(true);
                }
                if (! Schema::hasColumn($table, 'robots_follow')) {
                    $blueprint->boolean('robots_follow')->default(true);
                }
                if (! Schema::hasColumn($table, 'canonical_url')) {
                    $blueprint->string('canonical_url')->nullable();
                }
            });
        }

        Schema::table('redirects', function (Blueprint $table): void {
            if (! Schema::hasColumn('redirects', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    public function down(): void
    {
        foreach (['products', 'categories', 'pages', 'collections'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $columns = array_values(array_filter([
                    Schema::hasColumn($table, 'robots_index') ? 'robots_index' : null,
                    Schema::hasColumn($table, 'robots_follow') ? 'robots_follow' : null,
                    Schema::hasColumn($table, 'canonical_url') ? 'canonical_url' : null,
                ]));

                if ($columns !== []) {
                    $blueprint->dropColumn($columns);
                }
            });
        }

        Schema::table('redirects', function (Blueprint $table): void {
            if (Schema::hasColumn('redirects', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};

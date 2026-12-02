<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('staff_roles')->insert([
            [
                'name' => 'Super admin',
                'slug' => 'super_admin',
                'permissions' => json_encode(['catalog', 'orders', 'content', 'customers', 'system']),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Order manager',
                'slug' => 'order_manager',
                'permissions' => json_encode(['orders', 'customers']),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Content editor',
                'slug' => 'content_editor',
                'permissions' => json_encode(['catalog', 'content']),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_roles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('profile_name')->default('My Measurements');
            $table->decimal('chest', 5, 1)->nullable();
            $table->decimal('waist', 5, 1)->nullable();
            $table->decimal('hip', 5, 1)->nullable();
            $table->decimal('kameez_length', 5, 1)->nullable();
            $table->decimal('sleeve_length', 5, 1)->nullable();
            $table->decimal('shoulder', 5, 1)->nullable();
            $table->decimal('armhole', 5, 1)->nullable();
            $table->decimal('trouser_length', 5, 1)->nullable();
            $table->string('unit')->default('inch');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};

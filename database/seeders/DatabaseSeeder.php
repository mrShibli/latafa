<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@latafa.com'],
            [
                'name' => 'Latafa Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
            ]
        );

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
            UnifiedAdminSeeder::class,
            DemoOpsSeeder::class,
            PageBrandContentSeeder::class,
            HomeSectionsSeeder::class,
            ProductCatalogSeeder::class,
        ]);
    }
}

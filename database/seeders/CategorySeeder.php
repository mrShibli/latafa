<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Unstitched Lawn',
                'slug' => 'unstitched-lawn',
                'description' => 'Breathable lawn edits cut for custom atelier finishing—light, layered, and made for warm-season dressing.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Chiffon Luxe',
                'slug' => 'chiffon-luxe',
                'description' => 'Fluid chiffon silhouettes with restrained embroidery and soft movement for evening and festive wear.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Ready-to-Wear',
                'slug' => 'ready-to-wear',
                'description' => 'Pret silhouettes tailored for immediate wear—clean lines, considered proportions, quiet luxury.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Festive Edit',
                'slug' => 'festive-edit',
                'description' => 'Celebratory pieces with antique gold accents, refined embellishment, and heirloom-ready fabrics.',
                'sort_order' => 4,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}

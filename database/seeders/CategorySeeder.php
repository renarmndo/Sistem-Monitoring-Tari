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
                'name' => 'Kids',
                'slug' => 'kids',
                'age_range' => '5–12 tahun',
                'description' => 'Program tari dasar untuk anak-anak guna melatih koordinasi tubuh, ritme, dan kepercayaan diri.',
                'is_active' => true,
            ],
            [
                'name' => 'Teen',
                'slug' => 'teen',
                'age_range' => '13–17 tahun',
                'description' => 'Program pengembangan teknik, koreografi, dan ekspresi panggung bagi remaja.',
                'is_active' => true,
            ],
            [
                'name' => 'Adult',
                'slug' => 'adult',
                'age_range' => '18+ tahun',
                'description' => 'Program tari dewasa mulai tingkat pemula hingga lanjutan dengan jadwal fleksibel.',
                'is_active' => true,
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

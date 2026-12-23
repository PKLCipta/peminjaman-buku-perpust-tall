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
                'name' => 'Pemrograman',
                'description' => 'Buku tentang bahasa pemrograman, pengembangan perangkat lunak, dan teknologi coding.',
            ],
            [
                'name' => 'Teknologi',
                'description' => 'Buku yang membahas perkembangan teknologi, komputer, jaringan, dan inovasi digital.',
            ],
            [
                'name' => 'Pendidikan',
                'description' => 'Buku yang berkaitan dengan pembelajaran, ilmu pengetahuan, dan pengembangan pendidikan.',
            ],
            [
                'name' => 'Novel',
                'description' => 'Buku cerita fiksi yang menyajikan berbagai kisah, karakter, dan kehidupan.',
            ],
            [
                'name' => 'Sejarah',
                'description' => 'Buku yang membahas peristiwa masa lalu, tokoh sejarah, dan perkembangan peradaban.',
            ],
            [
                'name' => 'Bisnis',
                'description' => 'Buku tentang kewirausahaan, manajemen, keuangan, dan strategi bisnis.',
            ],
            [
                'name' => 'Agama',
                'description' => 'Buku yang membahas ajaran, nilai-nilai, dan pengetahuan keagamaan.',
            ],
            [
                'name' => 'Sains',
                'description' => 'Buku yang membahas ilmu pengetahuan alam, penelitian, dan fenomena ilmiah.',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}

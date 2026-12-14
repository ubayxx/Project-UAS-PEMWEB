<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Tenda', 'slug' => 'tenda', 'description' => 'Tenda dan perlindungan untuk kegiatan berkemah.', 'icon' => 'tent'],
            ['name' => 'Tidur', 'slug' => 'tidur', 'description' => 'Perlengkapan tidur agar istirahat tetap nyaman di alam terbuka.', 'icon' => 'moon'],
            ['name' => 'Masak', 'slug' => 'masak', 'description' => 'Peralatan memasak dan penyimpanan makanan saat berkemah.', 'icon' => 'flame'],
            ['name' => 'Carrier & Tas', 'slug' => 'carrier-tas', 'description' => 'Tas untuk membawa perlengkapan dalam perjalanan.', 'icon' => 'backpack'],
            ['name' => 'Penerangan & Navigasi', 'slug' => 'penerangan-navigasi', 'description' => 'Perlengkapan penerangan dan navigasi jalur.', 'icon' => 'compass'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}

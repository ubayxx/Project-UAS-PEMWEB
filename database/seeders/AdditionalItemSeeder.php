<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class AdditionalItemSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['paket' => 'Paket Camping', 'furnitur' => 'Furnitur Camping'] as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'icon' => 'tent', 'description' => $name.' untuk perjalanan bersama keluarga dan teman.']);
        }
        $items = [
            'paket' => [
                ['Paket Camping Solo', 95000, 3, 'Tenda kecil, matras dan kantong tidur.'],
                ['Paket Camping Berdua', 145000, 4, 'Tenda, dua matras, dua kantong tidur dan lentera.'],
                ['Paket Keluarga 4 Orang', 235000, 2, 'Tenda keluarga, empat matras dan empat kantong tidur.'],
                ['Paket Piknik', 65000, 5, 'Dua kursi, meja lipat dan tikar.'],
                ['Paket Dapur Lapangan', 60000, 3, 'Kompor, nesting, ketel dan empat set alat makan.'],
                ['Paket Tektok', 45000, 6, 'Daypack, lampu kepala dan trekking pole.']],
            'furnitur' => [
                ['Kursi Lipat Mini', 10000, 12, 'Bangku ringkas tanpa sandaran.'],
                ['Kursi Lipat High Back', 25000, 8, 'Sandaran tinggi dan tas jinjing.'],
                ['Meja Lipat Aluminium', 30000, 5, 'Meja dengan permukaan gulung.'],
                ['Meja Piknik 4 Orang', 45000, 3, 'Meja makan dengan empat bangku.'],
                ['Rak Lipat 3 Tingkat', 20000, 4, 'Rak susun untuk alat masak.'],
                ['Tikar Piknik 2 x 2 Meter', 15000, 8, 'Alas duduk tahan lembap.']],
            'tenda' => [
                ['Tenda Keluarga 6 Orang', 150000, 3, 'Dua ruang tidur dan teras depan.'],
                ['Tenda Dome 8 Orang', 185000, 2, 'Tenda besar dengan dua pintu.'],
                ['Tenda Regu 10 Orang', 225000, 2, 'Tenda memanjang untuk kelompok.'],
                ['Tenda Toilet Portabel', 35000, 4, 'Bilik untuk mandi atau berganti pakaian.']],
            'masak' => [
                ['Ketel Camping 1 Liter', 10000, 6, 'Ketel dengan gagang lipat.'],
                ['Grill BBQ Lipat', 30000, 4, 'Panggangan arang dengan kisi lepas pasang.'],
                ['Jeriken Lipat 10 Liter', 10000, 7, 'Wadah air dengan keran.']],
            'tidur' => [
                ['Bantal Tiup', 8000, 10, 'Bantal perjalanan dengan sarung lembut.'],
                ['Kasur Angin Double', 50000, 4, 'Kasur dua orang dengan pompa tangan.']],
            'carrier-tas' => [
                ['Carrier 80 Liter', 65000, 3, 'Tas ekspedisi dengan kompartemen bawah.'],
                ['Dry Bag 15 Liter', 15000, 6, 'Kantong gulung untuk melindungi pakaian dari percikan air.']],
            'penerangan-navigasi' => [['Lampu Hias Tenda 10 Meter', 15000, 8, 'Lampu USB berwarna hangat untuk teras tenda.']],
        ];
        $categoryIds = Category::whereIn('slug', array_keys($items))->pluck('id', 'slug');
        foreach ($items as $slug => $products) {
            foreach ($products as [$name,$dailyPrice,$stock,$description]) {
                Item::firstOrCreate(['name' => $name], [
                    'category_id' => $categoryIds[$slug],
                    'brand' => 'KemahIn',
                    'daily_price' => $dailyPrice,
                    'stock' => $stock,
                    'condition' => 'Baik',
                    'image' => '',
                    'description' => $description,
                ]);
            }
        }
    }
}

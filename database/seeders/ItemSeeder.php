<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['category' => 'tenda', 'name' => 'Tenda Dome 2 Orang', 'brand' => 'Eiger', 'daily_price' => 75000, 'stock' => 6, 'condition' => 'Baik', 'image' => 'items/tenda-dome-2.jpg', 'description' => 'Tenda dome ringkas untuk dua orang, lengkap dengan flysheet dan pasak.'],
            ['category' => 'tenda', 'name' => 'Tenda Dome 4 Orang', 'brand' => 'Consina', 'daily_price' => 110000, 'stock' => 4, 'condition' => 'Baik', 'image' => 'items/tenda-dome-4.jpg', 'description' => 'Tenda keluarga kapasitas empat orang dengan ventilasi samping.'],
            ['category' => 'tenda', 'name' => 'Tenda Ultralight 2 Orang', 'brand' => 'Naturehike', 'daily_price' => 95000, 'stock' => 3, 'condition' => 'Baik', 'image' => 'items/tenda-ultralight-2.jpg', 'description' => 'Tenda ringan untuk trekking dan pendakian beberapa hari.'],
            ['category' => 'tenda', 'name' => 'Tarp Camping 3 x 3 Meter', 'brand' => 'Arei', 'daily_price' => 35000, 'stock' => 8, 'condition' => 'Baik', 'image' => 'items/tarp-3x3.jpg', 'description' => 'Tarp serbaguna sebagai pelindung tambahan dari matahari dan hujan.'],
            ['category' => 'tidur', 'name' => 'Sleeping Bag Polar', 'brand' => 'Eiger', 'daily_price' => 25000, 'stock' => 10, 'condition' => 'Baik', 'image' => 'items/sleeping-bag-polar.jpg', 'description' => 'Kantong tidur hangat dengan bahan dalam yang lembut.'],
            ['category' => 'tidur', 'name' => 'Sleeping Bag Ultralight', 'brand' => 'Consina', 'daily_price' => 30000, 'stock' => 7, 'condition' => 'Baik', 'image' => 'items/sleeping-bag-ultralight.jpg', 'description' => 'Kantong tidur ringan dengan tas kompresi.'],
            ['category' => 'tidur', 'name' => 'Matras Busa Lipat', 'brand' => 'Arei', 'daily_price' => 12000, 'stock' => 10, 'condition' => 'Baik', 'image' => 'items/matras-busa.jpg', 'description' => 'Matras busa lipat untuk alas tidur di dalam tenda.'],
            ['category' => 'tidur', 'name' => 'Matras Angin', 'brand' => 'Naturehike', 'daily_price' => 35000, 'stock' => 5, 'condition' => 'Baik', 'image' => 'items/matras-angin.jpg', 'description' => 'Matras tiup yang ringkas dengan pompa kaki terintegrasi.'],
            ['category' => 'tidur', 'name' => 'Hammock Parasut', 'brand' => 'Consina', 'daily_price' => 20000, 'stock' => 6, 'condition' => 'Baik', 'image' => 'items/hammock-parasut.jpg', 'description' => 'Hammock nilon dengan tali pengikat pohon.'],
            ['category' => 'masak', 'name' => 'Kompor Portable Ultralight', 'brand' => 'Fire Maple', 'daily_price' => 30000, 'stock' => 6, 'condition' => 'Baik', 'image' => 'items/kompor-portable.jpg', 'description' => 'Kompor ulir dengan kaki lipat untuk memasak di alam terbuka.'],
            ['category' => 'masak', 'name' => 'Nesting Set 3 in 1', 'brand' => 'Eiger', 'daily_price' => 18000, 'stock' => 8, 'condition' => 'Baik', 'image' => 'items/nesting-set.jpg', 'description' => 'Set panci aluminium berisi panci, wajan, dan ketel kecil.'],
            ['category' => 'masak', 'name' => 'Cooler Box 25 Liter', 'brand' => 'Marina', 'daily_price' => 40000, 'stock' => 4, 'condition' => 'Baik', 'image' => 'items/cooler-box-25.jpg', 'description' => 'Kotak pendingin kapasitas 25 liter untuk perjalanan kelompok.'],
            ['category' => 'carrier-tas', 'name' => 'Carrier 45 Liter', 'brand' => 'Consina', 'daily_price' => 40000, 'stock' => 7, 'condition' => 'Baik', 'image' => 'items/carrier-45l.jpg', 'description' => 'Carrier untuk pendakian singkat dengan rangka internal.'],
            ['category' => 'carrier-tas', 'name' => 'Carrier 60 Liter', 'brand' => 'Eiger', 'daily_price' => 55000, 'stock' => 5, 'condition' => 'Baik', 'image' => 'items/carrier-60l.jpg', 'description' => 'Carrier kapasitas besar dengan rain cover dan penyangga punggung.'],
            ['category' => 'carrier-tas', 'name' => 'Daypack 20 Liter', 'brand' => 'Arei', 'daily_price' => 25000, 'stock' => 9, 'condition' => 'Baik', 'image' => 'items/daypack-20l.jpg', 'description' => 'Tas harian ringan untuk perjalanan satu hari.'],
            ['category' => 'penerangan-navigasi', 'name' => 'Headlamp LED Rechargeable', 'brand' => 'Nitecore', 'daily_price' => 20000, 'stock' => 8, 'condition' => 'Baik', 'image' => 'items/headlamp-led.jpg', 'description' => 'Lampu kepala isi ulang dengan beberapa mode penerangan.'],
            ['category' => 'penerangan-navigasi', 'name' => 'Lampu Tenda LED', 'brand' => 'Naturehike', 'daily_price' => 15000, 'stock' => 7, 'condition' => 'Baik', 'image' => 'items/lampu-tenda.jpg', 'description' => 'Lampu gantung tenda dengan pengaturan tingkat cahaya.'],
            ['category' => 'penerangan-navigasi', 'name' => 'Trekking Pole Aluminium', 'brand' => 'Consina', 'daily_price' => 18000, 'stock' => 10, 'condition' => 'Baik', 'image' => 'items/trekking-pole.jpg', 'description' => 'Tongkat trekking teleskopik yang dapat disetel panjangnya.'],
            ['category' => 'penerangan-navigasi', 'name' => 'Kompas Bidik', 'brand' => 'Brunton', 'daily_price' => 12000, 'stock' => 5, 'condition' => 'Baik', 'image' => 'items/kompas-bidik.jpg', 'description' => 'Kompas bidik dengan skala azimut untuk navigasi dasar.'],
            ['category' => 'penerangan-navigasi', 'name' => 'GPS Genggam', 'brand' => 'Garmin', 'daily_price' => 85000, 'stock' => 2, 'condition' => 'Baik', 'image' => 'items/gps-genggam.jpg', 'description' => 'GPS genggam dengan peta dasar untuk rute pendakian.'],
        ];

        foreach ($items as $item) {
            $category = Category::where('slug', $item['category'])->firstOrFail();
            unset($item['category']);

            Item::updateOrCreate(
                ['name' => $item['name']],
                [...$item, 'category_id' => $category->id],
            );
        }
    }
}

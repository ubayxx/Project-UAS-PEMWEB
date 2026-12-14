<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array{category_id: CategoryFactory, name: string, brand: string, daily_price: int, stock: int, condition: string, image: string, description: string}
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'brand' => 'KemahIn',
            'daily_price' => 25000,
            'stock' => 10,
            'condition' => 'Baik',
            'image' => '',
            'description' => fake()->sentence(),
        ];
    }
}

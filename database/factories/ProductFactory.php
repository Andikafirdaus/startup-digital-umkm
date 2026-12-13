<?php

namespace Database\Factories;

use App\Models\{Category, Product, StoreSetting, Umkm};
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(), 'umkm_id' => Umkm::factory(),
            'name' => 'Kue '.fake()->unique()->numerify('#####'), 'slug' => fake()->unique()->uuid(),
            'description' => 'Kudapan untuk pengujian.', 'base_price' => 20000,
            'price' => fn (array $attributes) => Product::sellingPrice((int) $attributes['base_price'], StoreSetting::markupPercent()),
            'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 10, 'image' => null,
            'is_best_seller' => false, 'is_recommended' => false, 'is_active' => true,
        ];
    }
}

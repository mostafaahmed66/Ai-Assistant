<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Category;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::inRandomOrder()->first()->id ?? Category::factory(),

            'name' => fake()->words(3, true),

            'description' => fake()->paragraph(),

            'price' => fake()->numberBetween(150, 2000),

            'style' => fake()->randomElement(['casual', 'formal', 'sport']),

            'color' => fake()->safeColorName(),

            'rating' => fake()->randomFloat(1, 3, 5),

            'sales_count' => fake()->numberBetween(0, 500),

            'stock' => fake()->numberBetween(0, 100),

            'is_active' => true,
        ];
    }
}


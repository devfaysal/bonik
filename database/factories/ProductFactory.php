<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-####??'),
            'name' => fake()->words(2, true),
            'price_minor' => fake()->numberBetween(100, 20000),
            'unit_cost_minor' => fake()->numberBetween(0, 10000),
        ];
    }
}

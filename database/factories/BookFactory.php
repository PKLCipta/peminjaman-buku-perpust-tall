<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'category_id' => Category::factory(),
            'published_year' => fake()->numberBetween(2000, 2026),
            'status' => 'tersedia',
            'stock' => fake()->numberBetween(1, 100),
        ];
    }
}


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
            'category_id' => Category::query()->inRandomOrder()->value('id')
                ?? Category::factory(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'published_year' => fake()->numberBetween(2015, 2026),
            'stock' => fake()->numberBetween(0, 20),
            'gambar' => 'https://picsum.photos/seed/book-'.fake()->unique()->numberBetween(1, 99999).'/300/450',
            'status' => 'tersedia',
        ];
    }
}

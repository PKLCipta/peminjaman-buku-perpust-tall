<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookItem;
use App\Models\PurchaseBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookItem>
 */
class BookItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'purchase_batch_id' => PurchaseBatch::factory(),
            'barcode' => 'BK-'.fake()->unique()->numerify('##########'),
            'condition' => 'baik',
            'status' => 'tersedia',
            'location' => null,
        ];
    }
}

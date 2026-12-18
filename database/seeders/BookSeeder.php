<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookItem;
use App\Models\Category;
use App\Models\PurchaseBatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $batch = PurchaseBatch::firstOrCreate(
                ['code' => 'SEEDER-INITIAL'],
                [
                    'purchased_at' => now()->toDateString(),
                    'supplier' => 'Seeder Perpustakaan',
                    'notes' => 'Batch awal data buku.',
                ]
            );

            $categoryIds = Category::query()->pluck('id');

            Book::factory()
                ->count(15)
                ->sequence(fn () => [
                    'category_id' => $categoryIds->random(),
                ])
                ->create()
                ->each(function (Book $book) use ($batch): void {
                    $stock = (int) $book->stock;

                    for ($i = 1; $i <= $stock; $i++) {
                        BookItem::create([
                            'book_id' => $book->id,
                            'purchase_batch_id' => $batch->id,
                            'barcode' => sprintf(
                                'SEED-B%d-%04d-%s',
                                $book->id,
                                $i,
                                Str::upper(Str::random(5))
                            ),
                            'condition' => 'baik',
                            'status' => 'tersedia',
                        ]);
                    }
                });
        });
    }
}

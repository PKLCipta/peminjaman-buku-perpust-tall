<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id')->all();

        if (empty($categories)) {
            throw new \RuntimeException('Kategori belum tersedia.');
        }

        $books = [
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 8],
            ['Bumi', 'Tere Liye', 'Gramedia', 2014, 10],
            ['Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia', 2009, 7],
            ['Filosofi Teras', 'Henry Manampiring', 'Kompas', 2018, 6],
            ['Atomic Habits', 'James Clear', 'Avery', 2018, 5],
            ['Rich Dad Poor Dad', 'Robert Kiyosaki', 'Plata Publishing', 1997, 9],
            ['The Psychology of Money', 'Morgan Housel', 'Harriman House', 2020, 4],
            ['Dilan 1990', 'Pidi Baiq', 'Pastel Books', 2014, 7],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 5],
            ['The Hobbit', 'J.R.R. Tolkien', 'George Allen & Unwin', 1937, 6],
            ['Sebuah Seni untuk Bersikap Bodo Amat', 'Mark Manson', 'HarperOne', 2016, 8],
            ['Pulang', 'Tere Liye', 'Republika', 2015, 6],
        ];

        foreach ($books as $index => $book) {
            Book::updateOrCreate(
                ['title' => $book[0]],
                [
                    'title' => $book[0],
                    'author' => $book[1],
                    'publisher' => $book[2],
                    'published_year' => $book[3],
                    'stock' => $book[4],
                    'category_id' => $categories[$index % count($categories)],
                    'gambar' => 'https://picsum.photos/seed/book-'
                        . ($index + 1) . '/300/450',
                    'status' => 'tersedia',
                ]
            );
        }
    }
}

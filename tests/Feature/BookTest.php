<?php

use App\Models\Book;
use App\Models\Category;

test('buku dapat dibuat', function () {
    $category = Category::factory()->create();

    $book = Book::factory()->create([
        'title' => 'Belajar Laravel',
        'category_id' => $category->id,
    ]);

    expect($book)
        ->title->toBe('Belajar Laravel')
        ->category_id->toBe($category->id);
});

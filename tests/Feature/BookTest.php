
<?php

use App\Models\Book;
use App\Models\Category;

// CREATE: Buku dapat dibuat
test('buku dapat dibuat', function () {
    $category = Category::factory()->create();

    $book = Book::factory()->create([
        'title' => 'Belajar Laravel',
        'category_id' => $category->id,
    ]);

    expect($book)
        ->title->toBe('Belajar Laravel')
        ->category_id->toBe($category->id);

    $this->assertDatabaseHas('books', [
        'id' => $book->id,
        'title' => 'Belajar Laravel',
    ]);
});

// READ: Buku dapat ditemukan berdasarkan ID
test('buku dapat ditemukan berdasarkan id', function () {
    $book = Book::factory()->create([
        'title' => 'Belajar PHP',
    ]);

    $foundBook = Book::find($book->id);

    expect($foundBook)->not->toBeNull()
        ->title->toBe('Belajar PHP');
});

// READ: Semua buku dapat ditampilkan
test('semua buku dapat diambil dari database', function () {
    $books = Book::factory()->count(20)->create();

    expect(Book::whereIn('id', $books->pluck('id'))->count())
        ->toBe(20);
});

// UPDATE: Data buku dapat diperbarui
test('data buku dapat diperbarui', function () {
    $book = Book::factory()->create([
        'title' => 'Belajar PHP',
    ]);

    $book->update([
        'title' => 'Belajar Laravel',
    ]);

    expect($book->fresh()->title)
        ->toBe('Belajar Laravel');

    $this->assertDatabaseHas('books', [
        'id' => $book->id,
        'title' => 'Belajar Laravel',
    ]);
});

// DELETE: Buku dapat dihapus
test('buku dapat dihapus', function () {
    $book = Book::factory()->create();

    $bookId = $book->id;

    $book->delete();

    $this->assertDatabaseMissing('books', [
        'id' => $bookId,
    ]);
});

// RELATION: Buku memiliki kategori
test('buku memiliki relasi kategori', function () {
    $category = Category::factory()->create();

    $book = Book::factory()->create([
        'category_id' => $category->id,
    ]);

    expect($book->category)
        ->not->toBeNull()
        ->id->toBe($category->id);
});

// RELATION: Buku dapat dimuat bersama kategori
test('buku dapat mengambil data kategori dengan eager loading', function () {
    $category = Category::factory()->create();

    $createdBook = Book::factory()->create([
        'category_id' => $category->id,
    ]);

    $book = Book::with('category')->findOrFail($createdBook->id);

    expect($book->relationLoaded('category'))->toBeTrue()
        ->and($book->category->id)->toBe($category->id);
});

// RELATION: Kategori memiliki banyak buku
test('kategori dapat memiliki banyak buku', function () {
    $category = Category::factory()->create();

    Book::factory()->count(3)->create([
        'category_id' => $category->id,
    ]);

    expect($category->books()->count())->toBe(3);
});

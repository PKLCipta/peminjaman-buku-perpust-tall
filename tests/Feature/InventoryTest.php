<?php

use App\Models\Book;
use App\Models\BookItem;
use App\Models\User;
use Livewire\Livewire;

// Admin berhasil menemukan eksemplar berdasarkan barcode.
test('admin dapat menemukan eksemplar menggunakan barcode', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $book = Book::factory()->create([
        'title' => 'Belajar Laravel',
    ]);

    $item = BookItem::factory()->create([
        'book_id' => $book->id,
        'barcode' => 'BK-1234567890',
    ]);

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', 'BK-1234567890')
        ->call('findBarcode')
        ->assertHasNoErrors()
        ->assertSet('barcodeInput', 'BK-1234567890')
        ->assertSet('scannedItemId', $item->id)
        ->assertSee('Belajar Laravel')
        ->assertSee('BK-1234567890');
});

// Barcode yang tidak terdaftar tidak menghasilkan eksemplar.
test('barcode yang tidak ditemukan menampilkan hasil kosong', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $book = Book::factory()->create();

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', 'BK-0000000000')
        ->call('findBarcode')
        ->assertHasNoErrors()
        ->assertSet('scannedItemId', null);
});

// Input barcode wajib diisi.
test('pencarian barcode tidak boleh kosong', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $book = Book::factory()->create();

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', '')
        ->call('findBarcode')
        ->assertHasErrors([
            'barcodeInput' => 'required',
        ]);
});

// Barcode yang diketik dengan huruf kecil dinormalisasi menjadi huruf besar.
test('pencarian barcode mengubah input menjadi huruf besar', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $book = Book::factory()->create();

    $item = BookItem::factory()->create([
        'book_id' => $book->id,
        'barcode' => 'BK-1234567890',
    ]);

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', 'bk-1234567890')
        ->call('findBarcode')
        ->assertHasNoErrors()
        ->assertSet('barcodeInput', 'BK-1234567890')
        ->assertSet('scannedItemId', $item->id);
});

// Barcode dari buku lain tetap dapat ditemukan.
test('admin dapat menemukan barcode dari buku lain', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $currentBook = Book::factory()->create();

    $otherBook = Book::factory()->create([
        'title' => 'Buku dari Inventaris Lain',
    ]);

    $item = BookItem::factory()->create([
        'book_id' => $otherBook->id,
        'barcode' => 'BK-9876543210',
    ]);

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $currentBook,
    ])
        ->set('barcodeInput', 'BK-9876543210')
        ->call('findBarcode')
        ->assertHasNoErrors()
        ->assertSet('scannedItemId', $item->id)
        ->assertSee('Buku dari Inventaris Lain');
});

// Hasil pencarian barcode dapat dibersihkan.
test('hasil pencarian barcode dapat dibersihkan', function () {
    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    $book = Book::factory()->create();

    $item = BookItem::factory()->create([
        'book_id' => $book->id,
    ]);

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', $item->barcode)
        ->set('scannedItemId', $item->id)
        ->call('clearBarcodeResult')
        ->assertSet('barcodeInput', '')
        ->assertSet('scannedItemId', null);
});

// Member tidak boleh mengakses halaman inventaris.
test('member tidak dapat mengakses halaman inventaris', function () {
    $user = User::factory()->create([
        'role' => 'member',
    ]);

    $book = Book::factory()->create();

    $this->actingAs($user)
        ->get(route('books.items', $book))
        ->assertForbidden();
});

// Petugas juga dapat menggunakan fitur scan barcode.
test('petugas dapat menemukan eksemplar menggunakan barcode', function () {
    $user = User::factory()->create([
        'role' => 'petugas',
    ]);

    $book = Book::factory()->create();

    $item = BookItem::factory()->create([
        'book_id' => $book->id,
        'barcode' => 'BK-5555555555',
    ]);

    $this->actingAs($user);

    Livewire::test('inventory', [
        'book' => $book,
    ])
        ->set('barcodeInput', 'BK-5555555555')
        ->call('findBarcode')
        ->assertHasNoErrors()
        ->assertSet('scannedItemId', $item->id);
});

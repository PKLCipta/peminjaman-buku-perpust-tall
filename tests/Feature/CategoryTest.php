<?php

use App\Models\Category;

test('kategori dapat dibuat', function () {
    $category = Category::factory()->create([
        'name' => 'Pemrograman',
        'description' => 'Buku tentang pemrograman',
    ]);

    expect($category->name)->toBe('Pemrograman');

    $this->assertDatabaseHas('categories', [
        'name' => 'Pemrograman',
    ]);
});

test('kategori dapat diedit', function () {
    $category = Category::factory()->create();

    $category->update([
        'name' => 'Teknologi',
        'description' => 'Buku teknologi',
    ]);

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Teknologi',
    ]);
});

test('kategori dapat dihapus', function () {
    $category = Category::factory()->create();

    $category->delete();

    $this->assertDatabaseMissing('categories', [
        'id' => $category->id,
    ]);
});

test('deskripsi kategori boleh kosong', function () {
    $category = Category::factory()->create([
        'description' => null,
    ]);

    expect($category->description)->toBeNull();
});

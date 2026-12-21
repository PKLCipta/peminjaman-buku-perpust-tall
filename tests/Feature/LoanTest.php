<?php

use App\Models\BookItem;
use App\Models\Loan;
use App\Models\User;
use Livewire\Livewire;

test('peminjaman dapat dibuat', function () {
    $loan = Loan::factory()->create();

    expect($loan->kode)->not->toBeEmpty()
        ->and($loan->status)->toBe('menunggu');

    $this->assertDatabaseHas('loans', [
        'id' => $loan->id,
        'kode' => $loan->kode,
    ]);
});

test('kode peminjaman harus unik', function () {
    $loan1 = Loan::factory()->create();
    $loan2 = Loan::factory()->create();

    expect($loan1->kode)->not->toBe($loan2->kode);
});

test('status awal peminjaman adalah menunggu', function () {
    $loan = Loan::factory()->create();

    expect($loan->status)->toBe('menunggu');
});

test('peminjaman memiliki relasi user dan buku', function () {
    $loan = Loan::factory()->create();

    expect($loan->user)->not->toBeNull()
        ->and($loan->book)->not->toBeNull();
});

test('peminjaman dapat memiliki petugas', function () {
    $loan = Loan::factory()->create();

    $petugas = User::factory()->create([
        'role' => 'petugas',
    ]);

    $loan->update([
        'petugas_id' => $petugas->id,
    ]);

    expect($loan->petugas->id)->toBe($petugas->id);
});

test('tanggal peminjaman menggunakan format date', function () {
    $loan = Loan::factory()->create();

    expect($loan->tanggal_pinjam)
        ->toBeInstanceOf(DateTimeInterface::class);
});

test('total denda dapat disimpan', function () {
    $loan = Loan::factory()->create([
        'total_denda' => 3000,
    ]);

    $this->assertDatabaseHas('loans', [
        'id' => $loan->id,
        'total_denda' => 3000,
    ]);
});

test('peminjaman dapat diperbarui menjadi dikembalikan', function () {
    $loan = Loan::factory()->create();

    $loan->update([
        'status' => 'dikembalikan',
        'tanggal_dikembalikan' => now()->toDateString(),
    ]);

    expect($loan->fresh()->status)->toBe('dikembalikan');
});

// ==========================================
// TEST TRANSAKSI PETUGAS DAN ADMIN
// ==========================================

test('petugas dapat membuat transaksi peminjaman untuk anggota', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
    ]);

    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    $bookItem = BookItem::factory()->create();

    Livewire::actingAs($petugas)
        ->test('loans')
        ->set('user_id', $anggota->id)
        ->set('book_id', $bookItem->book_id)
        ->set('tanggal_pinjam', today()->toDateString())
        ->set('tanggal_kembali', today()->addDays(7)->toDateString())
        ->call('saveStaff')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('loans', [
        'user_id' => $anggota->id,
        'book_id' => $bookItem->book_id,
        'book_item_id' => $bookItem->id,
        'petugas_id' => $petugas->id,
        'status' => 'dipinjam',
    ]);

    expect($bookItem->fresh()->status)->toBe('dipinjam');
});

test('admin dapat membuat transaksi peminjaman untuk anggota', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    $bookItem = BookItem::factory()->create();

    Livewire::actingAs($admin)
        ->test('loans')
        ->set('user_id', $anggota->id)
        ->set('book_id', $bookItem->book_id)
        ->set('tanggal_pinjam', today()->toDateString())
        ->set('tanggal_kembali', today()->addDays(7)->toDateString())
        ->call('saveStaff')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('loans', [
        'user_id' => $anggota->id,
        'book_id' => $bookItem->book_id,
        'book_item_id' => $bookItem->id,
        'petugas_id' => $admin->id,
        'status' => 'dipinjam',
    ]);

    expect($bookItem->fresh()->status)->toBe('dipinjam');
});

test('anggota tidak dapat membuat transaksi melalui fitur petugas', function () {
    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    Livewire::actingAs($anggota)
        ->test('loans')
        ->call('saveStaff')
        ->assertForbidden();

    $this->assertDatabaseCount('loans', 0);
});

test('transaksi tidak dapat dibuat jika inventaris buku tidak tersedia', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
    ]);

    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    $bookItem = BookItem::factory()->create([
        'status' => 'dipinjam',
    ]);

    Livewire::actingAs($petugas)
        ->test('loans')
        ->set('user_id', $anggota->id)
        ->set('book_id', $bookItem->book_id)
        ->set('tanggal_pinjam', today()->toDateString())
        ->set('tanggal_kembali', today()->addDays(7)->toDateString())
        ->call('saveStaff')
        ->assertHasErrors(['book_id']);

    $this->assertDatabaseCount('loans', 0);

    expect($bookItem->fresh()->status)->toBe('dipinjam');
});

test('anggota tidak dapat meminjam buku yang sama ketika masih memiliki peminjaman aktif', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
    ]);

    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    $bookItem = BookItem::factory()->create();

    Loan::factory()->create([
        'user_id' => $anggota->id,
        'book_id' => $bookItem->book_id,
        'status' => 'dipinjam',
    ]);

    Livewire::actingAs($petugas)
        ->test('loans')
        ->set('user_id', $anggota->id)
        ->set('book_id', $bookItem->book_id)
        ->set('tanggal_pinjam', today()->toDateString())
        ->set('tanggal_kembali', today()->addDays(7)->toDateString())
        ->call('saveStaff')
        ->assertHasErrors(['book_id']);

    $this->assertDatabaseCount('loans', 1);

    expect($bookItem->fresh()->status)->toBe('tersedia');
});

test('transaksi baru mencatat eksemplar dan petugas yang membuatnya', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
    ]);

    $anggota = User::factory()->create([
        'role' => 'member',
    ]);

    $bookItem = BookItem::factory()->create();

    Livewire::actingAs($petugas)
        ->test('loans')
        ->set('user_id', $anggota->id)
        ->set('book_id', $bookItem->book_id)
        ->set('tanggal_pinjam', today()->toDateString())
        ->set('tanggal_kembali', today()->addDays(7)->toDateString())
        ->call('saveStaff')
        ->assertHasNoErrors();

    $loan = Loan::query()
        ->where('user_id', $anggota->id)
        ->where('book_id', $bookItem->book_id)
        ->firstOrFail();

    expect($loan->book_item_id)->toBe($bookItem->id)
        ->and($loan->petugas_id)->toBe($petugas->id)
        ->and($loan->status)->toBe('dipinjam');
});

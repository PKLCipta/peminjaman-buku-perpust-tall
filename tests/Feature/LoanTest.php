
<?php

use App\Models\Loan;
use App\Models\User;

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

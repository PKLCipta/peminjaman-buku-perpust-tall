<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode' => 'PJM-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'petugas_id' => null,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali' => now()->addDays(7)->toDateString(),
            'tanggal_dikembalikan' => null,
            'total_denda' => 0,
            'keterangan' => null,
            'status' => 'menunggu',
        ];
    }
}

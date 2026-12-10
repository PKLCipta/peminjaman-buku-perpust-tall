<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    public function definition(): array
    {
        $tanggalPinjam = fake()->dateTimeBetween('-30 days', 'today');

        return [
            'kode' => 'PJM'.now()->format('ymdHis').Str::upper(Str::random(5)),
            'user_id' => User::where('role', 'member')
                ->inRandomOrder()
                ->value('id') ?? User::factory(),

            'book_id' => Book::inRandomOrder()->value('id')
                ?? Book::factory(),

            'petugas_id' => null,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_kembali' => (clone $tanggalPinjam)->modify('+7 days'),
            'tanggal_dikembalikan' => null,
            'total_denda' => 0,
            'keterangan' => null,
            'status' => 'menunggu',
        ];
    }
}

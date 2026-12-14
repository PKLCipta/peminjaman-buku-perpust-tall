<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\BookItem;
use App\Models\Loan;
use App\Models\PurchaseBatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BackfillBookItems extends Command
{
    protected $signature = 'books:backfill-items';

    protected $description = 'Mengubah stok buku lama menjadi item fisik';

    public function handle(): int
    {
        try {
            $result = DB::transaction(function () {
                // Cegah backfill ganda.
                if (BookItem::query()->exists()) {
                    throw new RuntimeException(
                        'BookItem sudah memiliki data. Backfill dibatalkan.'
                    );
                }

                $books = Book::query()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $activeLoans = Loan::query()
                    ->where('status', 'dipinjam')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // Pastikan seluruh peminjaman aktif belum terhubung
                // dengan item fisik.
                if ($activeLoans->contains(
                    fn (Loan $loan) => $loan->book_item_id !== null
                )) {
                    throw new RuntimeException(
                        'Ada peminjaman aktif yang sudah terhubung dengan BookItem.'
                    );
                }

                $booksById = $books->keyBy('id');

                foreach ($activeLoans as $loan) {
                    if (! $booksById->has($loan->book_id)) {
                        throw new RuntimeException(
                            "Buku untuk Loan ID {$loan->id} tidak ditemukan."
                        );
                    }
                }

                foreach ($books as $book) {
                    $stock = $book->getRawOriginal('stock');

                    if ($stock !== null && (! is_numeric($stock) || (int) $stock < 0)) {
                        throw new RuntimeException(
                            "Stok buku ID {$book->id} tidak valid."
                        );
                    }
                }

                // Buat batch migrasi.
                $batch = PurchaseBatch::create([
                    'code' => 'MIGRASI-DATA-LAMA-'
                        .now()->format('YmdHis')
                        .'-'
                        .Str::upper(Str::random(5)),
                    'purchased_at' => null,
                    'supplier' => 'Data inventaris lama',
                    'notes' => 'Batch hasil backfill stok buku lama.',
                ]);

                $availableCount = 0;
                $borrowedCount = 0;

                // Buat item tersedia berdasarkan stok lama.
                // Hitung jumlah peminjaman aktif per buku.
                $activeLoansByBook = $activeLoans->groupBy('book_id');

                // Buat item tersedia berdasarkan stok lama dikurangi
                // jumlah item yang sedang dipinjam.
                foreach ($books as $book) {
                    $borrowedForBook = $activeLoansByBook
                        ->get($book->id, collect())
                        ->count();

                    $availableStock = (int) $book->stock - $borrowedForBook;

                    if ($availableStock < 0) {
                        throw new RuntimeException(
                            "Jumlah peminjaman aktif melebihi stok buku ID {$book->id}."
                        );
                    }

                    for ($i = 1; $i <= $availableStock; $i++) {
                        BookItem::create([
                            'book_id' => $book->id,
                            'purchase_batch_id' => $batch->id,
                            'barcode' => sprintf(
                                'LEGACY-B%d-A%04d',
                                $book->id,
                                $i
                            ),
                            'condition' => 'baik',
                            'status' => 'tersedia',
                        ]);

                        $availableCount++;
                    }
                }

                // Buat item untuk peminjaman yang masih aktif.
                foreach ($activeLoans as $loan) {
                    $item = BookItem::create([
                        'book_id' => $loan->book_id,
                        'purchase_batch_id' => $batch->id,
                        'barcode' => 'LEGACY-L'.$loan->id,
                        'condition' => 'baik',
                        'status' => 'dipinjam',
                    ]);

                    $loan->update([
                        'book_item_id' => $item->id,
                    ]);

                    $borrowedCount++;
                }

                return [
                    'batch' => $batch->code,
                    'available' => $availableCount,
                    'borrowed' => $borrowedCount,
                ];
            });

            $this->info('Backfill berhasil!');
            $this->line('Batch: '.$result['batch']);
            $this->line('Item tersedia: '.$result['available']);
            $this->line('Item dipinjam: '.$result['borrowed']);
            $this->line(
                'Total item: '
                .($result['available'] + $result['borrowed'])
            );

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error('Backfill gagal: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

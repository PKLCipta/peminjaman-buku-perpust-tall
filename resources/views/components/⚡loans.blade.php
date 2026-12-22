
<?php

use App\Models\Book;
use App\Models\BookItem;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filterStatus = '';

    public ?int $loanId = null;

    public ?int $book_id = null;

    public string $staffBookSearch = '';

    public ?int $selectedBookItemId = null;

    public ?int $user_id = null;

    public string $tanggal_pinjam = '';

    public string $tanggal_kembali = '';

    public string $tanggal_dikembalikan = '';

    public string $keterangan = '';

    public string $returnCondition = 'baik';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    // ==========================================
    // ROLE
    // ==========================================

    #[Computed]
    public function isStaff(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'petugas']);
    }

    #[Computed]
    public function isPetugas(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'petugas'], true);
    }

    // ==========================================
    // DATA PEMINJAMAN
    // ==========================================

    #[Computed]
    public function loans()
    {
        return Loan::query()
            ->with(['book', 'user', 'petugas'])
            ->when(
                ! $this->isStaff,
                fn ($q) => $q->where('user_id', auth()->id())
            )
            ->when(
                $this->filterStatus,
                fn ($q) => $q->where('status', $this->filterStatus)
            )
            ->when($this->search, function ($q) {
                $q->where(function ($q) {
                    $q->where('kode', 'like', "%{$this->search}%")
                        ->orWhereHas(
                            'book',
                            fn ($b) => $b->where('title', 'like', "%{$this->search}%")
                        )
                        ->orWhereHas(
                            'user',
                            fn ($u) => $u->where('name', 'like', "%{$this->search}%")
                        );
                });
            })
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function availableBooks()
    {
        return Book::query()
            ->whereHas('bookItems', fn ($query) => $query->borrowable())
            ->withCount([
                'bookItems as available_stock' => fn ($query) => $query->borrowable(),
            ])
            ->orderBy('title')
            ->get();
    }

    #[Computed]
    public function members()
    {
        return User::query()
            ->where('role', 'member')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function selectedLoan()
    {
        return $this->loanId
            ? Loan::with(['book', 'user'])->find($this->loanId)
            : null;
    }

    // ==========================================
    // MEMBER: AJUKAN PEMINJAMAN
    // ==========================================

    public function create(): void
    {
        abort_unless(auth()->user()->role === 'member', 403);

        $this->reset(['loanId', 'book_id', 'keterangan']);

        $this->returnCondition = 'baik';

        $this->tanggal_pinjam = now()->toDateString();
        $this->tanggal_kembali = now()->addDays(7)->toDateString();

        $this->resetValidation();

        Flux::modal('loan-form')->show();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->role === 'member', 403);

        $this->validate([
            'book_id' => [
                'required',
                Rule::exists('books', 'id')->where(function ($query) {
                    $query->whereExists(function ($subquery) {
                        $subquery->select(DB::raw(1))
                            ->from('book_items')
                            ->whereColumn('book_items.book_id', 'books.id')
                            ->where('book_items.status', 'tersedia')
                            ->whereIn(
                                'book_items.condition',
                                BookItem::BORROWABLE_CONDITIONS
                            );
                    });
                }),
            ],
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_pinjam'],
        ]);

        try {
            DB::transaction(function () {
                $book = Book::query()
                    ->whereKey($this->book_id)
                    ->whereHas('bookItems', fn ($query) => $query->borrowable())
                    ->lockForUpdate()
                    ->first();

                if (! $book) {
                    throw new \Exception(__('loans.book_unavailable'));
                }

                $sudahAda = Loan::where('user_id', auth()->id())
                    ->where('book_id', $book->id)
                    ->whereIn('status', ['menunggu', 'dipinjam'])
                    ->exists();

                if ($sudahAda) {
                    throw new \Exception(__('loans.active_loan'));
                }

                $loan = Loan::create([
                    'kode' => 'PJM'.now()->format('ymdHis').Str::upper(Str::random(3)),
                    'user_id' => auth()->id(),
                    'book_id' => $book->id,
                    'tanggal_pinjam' => $this->tanggal_pinjam,
                    'tanggal_kembali' => $this->tanggal_kembali,
                    'status' => 'menunggu',
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $book->title,
                        'nama_peminjam' => auth()->user()->name,
                        'status' => $loan->status,
                    ])
                    ->log('Mengajukan peminjaman buku '.$book->title);
            });

            $this->reset(['book_id']);

            Flux::modal('loan-form')->close();

            Flux::toast(__('loans.request_success'));

        } catch (\Throwable $e) {
            Log::error('Gagal mengajukan peminjaman: '.$e->getMessage());

            if (in_array($e->getMessage(), [
                __('loans.book_unavailable'),
                __('loans.active_loan'),
            ])) {
                $this->addError('book_id', $e->getMessage());

                return;
            }

            Flux::toast(
                text: __('loans.borrow_error'),
                variant: 'danger'
            );
        }
    }

    // ==========================================
    // PETUGAS: MEMBUAT TRANSAKSI
    // ==========================================

    public function staffCreate(): void
    {
        abort_unless($this->isPetugas, 403);

        $this->reset([
            'loanId',
            'user_id',
            'book_id',
            'keterangan',
            'staffBookSearch',
            'selectedBookItemId',
        ]);

        $this->tanggal_pinjam = now()->toDateString();
        $this->tanggal_kembali = now()->addDays(7)->toDateString();

        $this->resetValidation();

        Flux::modal('staff-loan-form')->show();
    }

    #[Computed]
    public function staffBookResults()
    {
        $search = trim($this->staffBookSearch);

        if ($search === '' || $this->selectedBookItemId) {
            return collect();
        }

        return BookItem::query()
            ->with('book')
            ->borrowable()
            ->where(function ($query) use ($search) {
                $query->where('barcode', 'like', "%{$search}%")
                    ->orWhereHas('book', function ($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', "%{$search}%");
                    });
            })
            ->orderBy('id')
            ->limit(10)
            ->get();
    }

    public function updatedStaffBookSearch(): void
    {
        $this->reset([
            'selectedBookItemId',
            'book_id',
        ]);

        $this->resetErrorBag('staffBookSearch');
        $this->resetErrorBag('selectedBookItemId');
    }

    public function findStaffBook(): void
    {
        abort_unless($this->isPetugas, 403);

        $barcode = trim($this->staffBookSearch);

        if ($barcode === '') {
            return;
        }

        $bookItem = BookItem::query()
            ->with('book')
            ->where('barcode', $barcode)
            ->first();

        if (! $bookItem) {
            $hasTitleResults = BookItem::query()
                ->borrowable()
                ->whereHas('book', function ($query) use ($barcode) {
                    $query->where('title', 'like', "%{$barcode}%");
                })
                ->exists();

            if (! $hasTitleResults) {
                $this->addError(
                    'staffBookSearch',
                    __('loans.book_unavailable')
                );
            }

            return;
        }

        if (! BookItem::query()->whereKey($bookItem->id)->borrowable()->exists()) {
            $this->addError(
                'staffBookSearch',
                __('loans.book_unavailable')
            );

            return;
        }

        $this->selectStaffBookItem($bookItem->id);
    }

    public function selectStaffBookItem(int $id): void
    {
        abort_unless($this->isPetugas, 403);

        $bookItem = BookItem::query()
            ->with('book')
            ->whereKey($id)
            ->borrowable()
            ->first();

        if (! $bookItem) {
            $this->addError(
                'staffBookSearch',
                __('loans.book_unavailable')
            );

            return;
        }

        $this->selectedBookItemId = $bookItem->id;
        $this->book_id = $bookItem->book_id;
        $this->staffBookSearch = $bookItem->book->title.' - '.$bookItem->barcode;

        $this->resetErrorBag('staffBookSearch');
        $this->resetErrorBag('selectedBookItemId');
    }

    public function saveStaff(): void
    {
        abort_unless($this->isPetugas, 403);

        $this->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'member'),
            ],
            'book_id' => [
                'required',
                Rule::exists('books', 'id')->where(function ($query) {
                    $query->whereExists(function ($subquery) {
                        $subquery->select(DB::raw(1))
                            ->from('book_items')
                            ->whereColumn('book_items.book_id', 'books.id')
                            ->where('book_items.status', 'tersedia')
                            ->whereIn(
                                'book_items.condition',
                                BookItem::BORROWABLE_CONDITIONS
                            );
                    });
                }),
            ],
            'selectedBookItemId' => [
                'nullable',
                'integer',
                'exists:book_items,id',
            ],
            'tanggal_pinjam' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'tanggal_kembali' => [
                'required',
                'date',
                'after:tanggal_pinjam',
            ],
        ]);

        try {
            $result = DB::transaction(function () {
                $bookItemQuery = BookItem::query()
                    ->where('book_id', $this->book_id)
                    ->borrowable()
                    ->lockForUpdate();

                // Jika petugas memilih hasil scan/pencarian, gunakan eksemplar itu.
                // Jika tidak, ambil eksemplar tersedia untuk kompatibilitas pemanggil lama.
                if ($this->selectedBookItemId) {
                    $bookItemQuery->whereKey($this->selectedBookItemId);
                }

                $bookItem = $bookItemQuery
                    ->orderBy('id')
                    ->first();

                if (! $bookItem) {
                    return 'book_unavailable';
                }

                $book = Book::query()
                    ->whereKey($bookItem->book_id)
                    ->lockForUpdate()
                    ->first();

                if (! $book) {
                    return 'book_unavailable';
                }

                $activeLoan = Loan::query()
                    ->where('user_id', $this->user_id)
                    ->where('book_id', $book->id)
                    ->whereIn('status', ['menunggu', 'dipinjam'])
                    ->exists();

                if ($activeLoan) {
                    return 'active_loan';
                }

                $bookItem->update([
                    'status' => 'dipinjam',
                ]);

                $loan = Loan::create([
                    'kode' => 'PJM'.now()->format('ymdHis').Str::upper(Str::random(3)),
                    'user_id' => $this->user_id,
                    'book_id' => $book->id,
                    'book_item_id' => $bookItem->id,
                    'tanggal_pinjam' => $this->tanggal_pinjam,
                    'tanggal_kembali' => $this->tanggal_kembali,
                    'status' => 'dipinjam',
                    'petugas_id' => auth()->id(),
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $book->title,
                        'barcode' => $bookItem->barcode,
                        'nama_peminjam' => $loan->user->name,
                        'status' => $loan->status,
                    ])
                    ->log('Membuat transaksi peminjaman buku '.$book->title);

                return 'success';
            });

            if ($result !== 'success') {
                if ($result === 'active_loan') {
                    $this->addError('book_id', __('loans.active_loan'));
                } else {
                    $this->addError('book_id', __('loans.book_unavailable'));
                }

                return;
            }

            $this->reset([
                'user_id',
                'book_id',
                'staffBookSearch',
                'selectedBookItemId',
            ]);

            Flux::modal('staff-loan-form')->close();

            Flux::toast(__('loans.transaction_success'));

        } catch (\Throwable $e) {
            Log::error('Gagal membuat transaksi petugas: '.$e->getMessage());

            Flux::toast(
                text: __('loans.transaction_error'),
                variant: 'danger'
            );
        }
    }

    // ==========================================
    // MEMBER: MEMBATALKAN PEMINJAMAN
    // ==========================================

    public function cancel(int $id): void
    {
        try {
            DB::transaction(function () use ($id) {
                $loan = Loan::lockForUpdate()->findOrFail($id);

                abort_unless($loan->user_id === auth()->id(), 403);

                if ($loan->status !== 'menunggu') {
                    throw new \Exception(__('loans.cancel_failed'));
                }

                $loan->update([
                    'status' => 'dibatalkan',
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $loan->book->title,
                        'nama_peminjam' => $loan->user->name,
                        'status' => $loan->status,
                    ])
                    ->log('Membatalkan peminjaman buku '.$loan->book->title);
            });

            Flux::toast(__('loans.cancel_success'));

        } catch (\Throwable $e) {
            Log::error('Gagal membatalkan peminjaman: '.$e->getMessage());

            Flux::toast(
                text: $e->getMessage() === __('loans.cancel_failed')
                    ? __('loans.cancel_failed')
                    : __('loans.cancel_error'),
                variant: 'danger'
            );
        }
    }

    // ==========================================
    // PETUGAS/ADMIN: MENYETUJUI PEMINJAMAN
    // ==========================================

    public function approve(int $id): void
    {
        abort_unless($this->isStaff, 403);

        try {
            $error = DB::transaction(function () use ($id) {
                $loan = Loan::lockForUpdate()->findOrFail($id);

                if ($loan->status !== 'menunggu') {
                    return __('loans.already_processed');
                }

                $book = Book::lockForUpdate()->findOrFail($loan->book_id);

                $bookItem = BookItem::query()
                    ->where('book_id', $book->id)
                    ->borrowable()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (! $bookItem) {
                    return __('loans.out_of_stock');
                }

                $bookItem->update([
                    'status' => 'dipinjam',
                ]);

                $loan->update([
                    'book_item_id' => $bookItem->id,
                    'status' => 'dipinjam',
                    'petugas_id' => auth()->id(),
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $book->title,
                        'barcode' => $bookItem->barcode,
                        'nama_peminjam' => $loan->user->name,
                        'status' => $loan->status,
                    ])
                    ->log('Menyetujui peminjaman buku '.$book->title);

                return null;
            });

            if ($error) {
                Flux::toast(text: $error, variant: 'danger');

                return;
            }

            Flux::toast(__('loans.approve_success'));

        } catch (\Throwable $e) {
            Log::error('Gagal menyetujui peminjaman: '.$e->getMessage());

            Flux::toast(
                text: __('loans.approve_error'),
                variant: 'danger'
            );
        }
    }

    // ==========================================
    // PETUGAS/ADMIN: MENOLAK PEMINJAMAN
    // ==========================================

    public function reject(int $id): void
    {
        abort_unless($this->isStaff, 403);

        try {
            DB::transaction(function () use ($id) {
                $loan = Loan::lockForUpdate()->findOrFail($id);

                if ($loan->status !== 'menunggu') {
                    throw new \Exception(__('loans.already_processed'));
                }

                $loan->update([
                    'status' => 'dibatalkan',
                    'petugas_id' => auth()->id(),
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $loan->book->title,
                        'nama_peminjam' => $loan->user->name,
                        'status' => $loan->status,
                    ])
                    ->log('Menolak peminjaman buku '.$loan->book->title);
            });

            Flux::toast(__('loans.reject_success'));

        } catch (\Throwable $e) {
            Log::error('Gagal menolak peminjaman: '.$e->getMessage());

            Flux::toast(
                text: $e->getMessage() === __('loans.already_processed')
                    ? __('loans.already_processed')
                    : __('loans.reject_error'),
                variant: 'danger'
            );
        }
    }

    // ==========================================
    // PETUGAS/ADMIN: PENGEMBALIAN
    // ==========================================

    public function confirmReturn(int $id): void
    {
        abort_unless($this->isStaff, 403);

        $loan = Loan::findOrFail($id);

        if ($loan->status !== 'dipinjam') {
            Flux::toast(
                text: __('loans.return_failed'),
                variant: 'danger'
            );

            return;
        }

        $this->resetValidation();

        $this->loanId = $loan->id;
        $this->tanggal_dikembalikan = now()->toDateString();
        $this->keterangan = '';
        $this->returnCondition = 'baik';

        Flux::modal('return-form')->show();
    }

    public function processReturn(): void
    {
        abort_unless($this->isStaff, 403);

        $loan = Loan::findOrFail($this->loanId);

        $this->validate([
            'tanggal_dikembalikan' => [
                'required',
                'date',
                'after_or_equal:'.$loan->tanggal_pinjam->toDateString(),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'returnCondition' => [
                'required',
                Rule::in(BookItem::CONDITIONS),
            ],
        ]);

        try {
            $denda = 0;

            $result = DB::transaction(function () use ($loan, &$denda) {
                $loan = Loan::lockForUpdate()->findOrFail($loan->id);

                if ($loan->status !== 'dipinjam') {
                    return 'already_processed';
                }

                if (! $loan->book_item_id) {
                    return 'item_not_linked';
                }

                $bookItem = BookItem::lockForUpdate()
                    ->findOrFail($loan->book_item_id);

                if (
                    $bookItem->book_id !== $loan->book_id ||
                    $bookItem->status !== 'dipinjam'
                ) {
                    return 'item_invalid';
                }

                $dikembalikan = Carbon::parse(
                    $this->tanggal_dikembalikan
                )->startOfDay();

                $batas = $loan->tanggal_kembali->copy()->startOfDay();

                $terlambat = $dikembalikan->gt($batas)
                    ? (int) $batas->diffInDays($dikembalikan)
                    : 0;

                $denda = $terlambat * Loan::DENDA_PER_HARI;

                $bookItem->update([
                    'status' => 'tersedia',
                    'condition' => $this->returnCondition,
                ]);

                $loan->update([
                    'tanggal_dikembalikan' => $dikembalikan,
                    'total_denda' => $denda,
                    'keterangan' => $this->keterangan ?: null,
                    'status' => 'dikembalikan',
                    'petugas_id' => auth()->id(),
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($loan)
                    ->withProperties([
                        'kode_peminjaman' => $loan->kode,
                        'nama_buku' => $loan->book->title,
                        'barcode' => $bookItem->barcode,
                        'kondisi_pengembalian' => $bookItem->condition,
                        'nama_peminjam' => $loan->user->name,
                        'total_denda' => $denda,
                        'status' => $loan->status,
                    ])
                    ->log('Mengembalikan buku '.$loan->book->title);

                return 'success';
            });

            if ($result !== 'success') {
                $message = match ($result) {
                    'item_not_linked' => __('loans.missing_book_item'),
                    'item_invalid' => __('loans.invalid_book_item'),
                    default => __('loans.already_processed'),
                };

                Flux::toast(
                    text: $message,
                    variant: 'danger'
                );

                return;
            }

            $this->reset([
                'loanId',
                'tanggal_dikembalikan',
                'keterangan',
            ]);

            $this->returnCondition = 'baik';

            Flux::modal('return-form')->close();

            Flux::toast(__('loans.return_success', [
                'denda' => number_format($denda, 0, ',', '.'),
            ]));

        } catch (\Throwable $e) {
            Log::error('Gagal memproses pengembalian: '.$e->getMessage());

            Flux::toast(
                text: __('loans.return_error'),
                variant: 'danger'
            );
        }
    }
};

?>

<div>
    {{-- Header --}}
    <div class="mb-6 flex items-center justify-between">
        <flux:heading size="xl">
            {{ __('loans.title') }}
        </flux:heading>

        @if ($this->isPetugas)
            <flux:button
                variant="primary"
                icon="plus"
                wire:click="staffCreate"
            >
                {{ __('loans.add_loan') }}
            </flux:button>
        @elseif (auth()->user()->role === 'member')
            <flux:button
                variant="primary"
                icon="plus"
                wire:click="create"
            >
                {{ __('loans.borrow_book') }}
            </flux:button>
        @endif
    </div>

    {{-- Search dan filter --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="$this->isStaff
                ? __('loans.search_staff')
                : __('loans.search_member')"
            class="flex-1"
        />

        <flux:select wire:model.live="filterStatus" class="sm:w-56">
            <flux:select.option value="">
                {{ __('loans.all_status') }}
            </flux:select.option>

            <flux:select.option value="menunggu">
                {{ __('loans.pending') }}
            </flux:select.option>

            <flux:select.option value="dipinjam">
                {{ __('loans.borrowed') }}
            </flux:select.option>

            <flux:select.option value="dikembalikan">
                {{ __('loans.returned') }}
            </flux:select.option>

            <flux:select.option value="dibatalkan">
                {{ __('loans.cancelled') }}
            </flux:select.option>
        </flux:select>
    </div>

    {{-- Tabel peminjaman --}}
    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.code') }}
                    </th>

                    @if ($this->isStaff)
                        <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                            {{ __('loans.borrower') }}
                        </th>
                    @endif

                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.book') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.borrow_date') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.due_date') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.return_date') }}
                    </th>

                    <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.fine') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                        {{ __('loans.status') }}
                    </th>

                    <th class="px-4 py-3"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->loans as $loan)
                    <tr wire:key="loan-{{ $loan->id }}">
                        <td class="px-4 py-3 font-mono text-xs text-zinc-900 dark:text-white">
                            {{ $loan->kode }}
                        </td>

                        @if ($this->isStaff)
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                {{ $loan->user->name }}
                            </td>
                        @endif

                        <td class="px-4 py-3 text-zinc-900 dark:text-white">
                            {{ $loan->book->title }}
                        </td>

                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $loan->tanggal_pinjam->format('d M Y') }}
                        </td>

                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $loan->tanggal_kembali->format('d M Y') }}
                        </td>

                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $loan->tanggal_dikembalikan?->format('d M Y') ?? '-' }}
                        </td>

                        <td class="px-4 py-3 text-right text-zinc-600 dark:text-zinc-300">
                            {{ $loan->total_denda > 0
                                ? 'Rp '.number_format($loan->total_denda, 0, ',', '.')
                                : '-' }}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <flux:badge
                                    size="sm"
                                    :color="match($loan->status) {
                                        'menunggu' => 'yellow',
                                        'dipinjam' => 'blue',
                                        'dikembalikan' => 'green',
                                        default => 'zinc',
                                    }"
                                >
                                    {{ match($loan->status) {
                                        'menunggu' => __('loans.pending'),
                                        'dipinjam' => __('loans.borrowed'),
                                        'dikembalikan' => __('loans.returned'),
                                        default => __('loans.cancelled'),
                                    } }}
                                </flux:badge>

                                @if (
                                    $loan->status === 'dipinjam' &&
                                    $loan->tanggal_kembali->isPast() &&
                                    ! $loan->tanggal_kembali->isToday()
                                )
                                    <flux:badge size="sm" color="red">
                                        {{ __('loans.overdue') }}
                                    </flux:badge>
                                @endif
                            </div>
                        </td>

                        {{-- Aksi --}}
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @if ($this->isStaff)
                                    @if ($loan->status === 'menunggu')
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            wire:click="approve({{ $loan->id }})"
                                        >
                                            {{ __('loans.approve') }}
                                        </flux:button>

                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            wire:click="reject({{ $loan->id }})"
                                            wire:confirm="{{ __('loans.reject_confirm') }}"
                                        >
                                            {{ __('loans.reject') }}
                                        </flux:button>
                                    @elseif ($loan->status === 'dipinjam')
                                        <flux:button
                                            size="sm"
                                            wire:click="confirmReturn({{ $loan->id }})"
                                        >
                                            {{ __('loans.return') }}
                                        </flux:button>
                                    @endif
                                @elseif ($loan->status === 'menunggu')
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        wire:click="cancel({{ $loan->id }})"
                                        wire:confirm="{{ __('loans.cancel_confirm') }}"
                                    >
                                        {{ __('loans.cancel') }}
                                    </flux:button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="{{ $this->isStaff ? 9 : 8 }}"
                            class="px-4 py-8 text-center text-zinc-500"
                        >
                            {{ __('loans.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $this->loans->links() }}
    </div>

    {{-- Modal tambah transaksi petugas --}}
    @if ($this->isPetugas)
        <flux:modal name="staff-loan-form" class="w-[min(92vw,56rem)] max-w-none">
            <form wire:submit="saveStaff" class="space-y-6">
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-700">
                    <flux:heading size="xl">
                        {{ __('loans.add_loan') }}
                    </flux:heading>

                    <flux:text size="sm" class="mt-1">
                        {{ __('loans.staff_description') }}
                    </flux:text>
                </div>

                {{-- Pilih anggota --}}
                <div class="space-y-2">
                    <flux:select
                        wire:model="user_id"
                        :label="__('loans.borrower_name')"
                        :placeholder="__('loans.select_member')"
                    >
                        @foreach ($this->members as $member)
                            <flux:select.option value="{{ $member->id }}">
                                {{ $member->name }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>

                    @error('user_id')
                        <flux:text color="red" size="sm">
                            {{ $message }}
                        </flux:text>
                    @enderror
                </div>

                {{-- Cari buku berdasarkan judul atau scan barcode --}}
                <div class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-900/40">
                    <flux:input
                        wire:model.live.debounce.300ms="staffBookSearch"
                        wire:keydown.enter.prevent="findStaffBook"
                        label="Judul Buku / Barcode"
                        placeholder="Ketik judul atau scan barcode..."
                        autocomplete="off"
                    />

                    @error('staffBookSearch')
                        <flux:text color="red" size="sm">
                            {{ $message }}
                        </flux:text>
                    @enderror

                    @if (! $selectedBookItemId && trim($staffBookSearch) !== '')
                        <div class="max-h-52 space-y-1 overflow-y-auto rounded-xl border border-zinc-200 p-2 dark:border-zinc-700">
                            @forelse ($this->staffBookResults as $item)
                                <button
                                    type="button"
                                    wire:key="staff-book-item-{{ $item->id }}"
                                    wire:click="selectStaffBookItem({{ $item->id }})"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg p-3 text-left transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                >
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">
                                            {{ $item->book->title }}
                                        </div>

                                        <div class="mt-1 text-xs text-zinc-500">
                                            Barcode: {{ $item->barcode }}
                                        </div>

                                        <div class="text-xs text-zinc-500">
                                            Kondisi: {{ $item->condition }}
                                        </div>
                                    </div>

                                    <span class="shrink-0 text-xs font-medium text-green-600">
                                        Tersedia
                                    </span>
                                </button>
                            @empty
                                <div class="p-3 text-center text-sm text-zinc-500">
                                    Buku atau barcode tidak ditemukan.
                                </div>
                            @endforelse
                        </div>
                    @endif

                    @error('selectedBookItemId')
                        <flux:text color="red" size="sm">
                            {{ $message }}
                        </flux:text>
                    @enderror

                    @if ($selectedBookItemId)
                        <div class="rounded-xl border border-green-200 bg-green-50 p-3 dark:border-green-900 dark:bg-green-950">
                            <div class="text-sm font-medium text-green-700 dark:text-green-300">
                                Eksemplar dipilih
                            </div>

                            <div class="mt-1 break-all text-sm text-green-800 dark:text-green-200">
                                {{ $staffBookSearch }}
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Tanggal transaksi --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <flux:input
                            wire:model="tanggal_pinjam"
                            type="date"
                            :label="__('loans.borrow_date_label')"
                        />

                        @error('tanggal_pinjam')
                            <flux:text color="red" size="sm">
                                {{ $message }}
                            </flux:text>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <flux:input
                            wire:model="tanggal_kembali"
                            type="date"
                            :label="__('loans.due_date_label')"
                        />

                        @error('tanggal_kembali')
                            <flux:text color="red" size="sm">
                                {{ $message }}
                            </flux:text>
                        @enderror
                    </div>
                </div>

                <flux:text size="sm">
                    {{ __('loans.fine_description', [
                        'fine' => 'Rp '.number_format(
                            Loan::DENDA_PER_HARI,
                            0,
                            ',',
                            '.'
                        ),
                    ]) }}
                </flux:text>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">
                            {{ __('loans.cancel_button') }}
                        </flux:button>
                    </flux:modal.close>

                    <flux:button
                        type="submit"
                        variant="primary"
                        wire:loading.attr="disabled"
                        wire:target="saveStaff"
                    >
                        <span wire:loading.remove wire:target="saveStaff">
                            {{ __('loans.save_transaction') }}
                        </span>

                        <span wire:loading wire:target="saveStaff">
                            {{ __('loans.saving') }}
                        </span>
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    {{-- Modal pengajuan peminjaman anggota --}}
    @if (auth()->user()->role === 'member')
        <flux:modal name="loan-form" class="md:w-96">
            <form wire:submit="save" class="space-y-6">
                <flux:heading size="lg">
                    {{ __('loans.borrow_book') }}
                </flux:heading>

                <flux:select
                    wire:model="book_id"
                    :label="__('loans.book')"
                    :placeholder="__('loans.select_book')"
                >
                    @foreach ($this->availableBooks as $book)
                        <flux:select.option value="{{ $book->id }}">
                            {{ $book->title }}
                            ({{ __('loans.stock') }} {{ $book->available_stock }})
                        </flux:select.option>
                    @endforeach
                </flux:select>

                @error('book_id')
                    <flux:text color="red" size="sm">
                        {{ $message }}
                    </flux:text>
                @enderror

                <flux:input
                    wire:model="tanggal_pinjam"
                    type="date"
                    :label="__('loans.borrow_date_label')"
                />

                @error('tanggal_pinjam')
                    <flux:text color="red" size="sm">
                        {{ $message }}
                    </flux:text>
                @enderror

                <flux:input
                    wire:model="tanggal_kembali"
                    type="date"
                    :label="__('loans.due_date_label')"
                />

                @error('tanggal_kembali')
                    <flux:text color="red" size="sm">
                        {{ $message }}
                    </flux:text>
                @enderror

                <flux:text size="sm">
                    {{ __('loans.fine_description', [
                        'fine' => 'Rp '.number_format(
                            Loan::DENDA_PER_HARI,
                            0,
                            ',',
                            '.'
                        ),
                    ]) }}
                </flux:text>

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">
                        {{ __('loans.submit') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    {{-- Modal pengembalian --}}
    @if ($this->isStaff)
        <flux:modal name="return-form" class="md:w-96">
            <form wire:submit="processReturn" class="space-y-6">
                <flux:heading size="lg">
                    {{ __('loans.return_process') }}
                </flux:heading>

                @if ($this->selectedLoan)
                    <div class="space-y-1 text-sm">
                        <div>
                            <span class="text-zinc-500">
                                {{ __('loans.book_label') }} :
                            </span>

                            {{ $this->selectedLoan->book->title }}
                        </div>

                        <div>
                            <span class="text-zinc-500">
                                {{ __('loans.borrower_label') }} :
                            </span>

                            {{ $this->selectedLoan->user->name }}
                        </div>

                        <div>
                            <span class="text-zinc-500">
                                {{ __('loans.due_date_label_detail') }} :
                            </span>

                            {{ $this->selectedLoan->tanggal_kembali->format('d M Y') }}
                        </div>
                    </div>
                @endif

                <flux:input
                    wire:model="tanggal_dikembalikan"
                    type="date"
                    :label="__('loans.return_date_label')"
                    :description="__('loans.fine_description', [
                        'fine' => 'Rp '.number_format(
                            Loan::DENDA_PER_HARI,
                            0,
                            ',',
                            '.'
                        ),
                    ])"
                />

                @error('tanggal_dikembalikan')
                    <flux:text color="red" size="sm">
                        {{ $message }}
                    </flux:text>
                @enderror

                <flux:select
                    wire:model="returnCondition"
                    :label="__('loans.return_condition')"
                >
                    <flux:select.option value="baru">
                        {{ __('loans.condition_new') }}
                    </flux:select.option>

                    <flux:select.option value="baik">
                        {{ __('loans.condition_good') }}
                    </flux:select.option>

                    <flux:select.option value="rusak_ringan">
                        {{ __('loans.condition_minor_damage') }}
                    </flux:select.option>

                    <flux:select.option value="rusak_berat">
                        {{ __('loans.condition_major_damage') }}
                    </flux:select.option>
                </flux:select>

                @error('returnCondition')
                    <flux:text color="red" size="sm">
                        {{ $message }}
                    </flux:text>
                @enderror

                <flux:textarea
                    wire:model="keterangan"
                    :label="__('loans.notes')"
                    rows="2"
                    :placeholder="__('loans.notes_placeholder')"
                />

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">
                        {{ __('loans.save_return') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>

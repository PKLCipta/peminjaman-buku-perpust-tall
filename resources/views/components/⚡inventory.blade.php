
    <?php

    use App\Models\Book;
    use App\Models\BookItem;
    use App\Models\PurchaseBatch;
    use App\Models\Loan;
    use Flux\Flux;
    use Illuminate\Contracts\Pagination\LengthAwarePaginator;
    use Illuminate\Database\Eloquent\Collection;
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

        public Book $book;

        #[Url]
        public string $search = '';

        public string $barcodeInput = '';

        public ?int $scannedItemId = null;

        #[Url]
        public string $filterCondition = '';

        #[Url]
        public string $filterStatus = '';

        public int $quantity = 1;

        public string $purchased_at = '';

        public string $supplier = '';

        public string $notes = '';

        public string $initialCondition = 'baru';

        public string $initialLocation = '';

        public ?int $editingItemId = null;

        public ?int $deletingItemId = null;

        public string $editCondition = 'baik';

        public string $editLocation = '';

        public function mount(Book $book): void
        {
            $this->book = $book;
            $this->purchased_at = now()->toDateString();
        }

        private function ensureStaff(): void
        {
            abort_unless(
                in_array(auth()->user()?->role, ['admin', 'petugas'], true),
                403
            );
        }

        public function updatedSearch(): void
        {
            $this->resetPage();
        }

        public function updatedFilterCondition(): void
        {
            $this->resetPage();
        }

        public function updatedFilterStatus(): void
        {
            $this->resetPage();
        }

        /**
         * Mencari eksemplar berdasarkan barcode.
         */
        public function findBarcode(): void
        {
            $this->ensureStaff();

            $validated = $this->validate([
                'barcodeInput' => ['required', 'string', 'max:100'],
            ]);

            $barcode = Str::upper(trim($validated['barcodeInput']));

            $this->barcodeInput = $barcode;

            $item = BookItem::query()
                ->where('barcode', $barcode)
                ->first();

            if (! $item) {
                $this->scannedItemId = null;

                Flux::toast(
                    text: __('inventory.barcode_not_found'),
                    variant: 'danger'
                );

                return;
            }

            $this->scannedItemId = $item->id;

            Flux::toast(
                text: __('inventory.barcode_found'),
                variant: 'success'
            );
        }

        /**
         * Data eksemplar hasil scan.
         */
        #[Computed]
        public function scannedItem(): ?BookItem
        {
            if (! $this->scannedItemId) {
                return null;
            }

            return BookItem::query()
                ->with(['book', 'purchaseBatch'])
                ->find($this->scannedItemId);
        }

        /**
         * Menghapus hasil pencarian barcode.
         */
        public function clearBarcodeResult(): void
        {
            $this->barcodeInput = '';
            $this->scannedItemId = null;

            $this->resetValidation('barcodeInput');
        }

        /**
         * Statistik inventaris.
         *
         * @return array{
         *     total: int,
         *     borrowable: int,
         *     borrowed: int,
         *     damaged: int
         * }
         */
        #[Computed]
        public function stats(): array
        {
            $items = BookItem::query()
                ->where('book_id', $this->book->id);

            return [
                'total' => (clone $items)->count(),
                'borrowable' => (clone $items)->borrowable()->count(),
                'borrowed' => (clone $items)->where('status', 'dipinjam')->count(),
                'damaged' => (clone $items)
                    ->whereIn('condition', ['rusak_ringan', 'rusak_berat'])
                    ->count(),
            ];
        }

        /**
         * Daftar item inventaris.
         *
         * @return LengthAwarePaginator<int, BookItem>
         */
        #[Computed]
        public function items(): LengthAwarePaginator
        {
            return BookItem::query()
                ->where('book_id', $this->book->id)
                ->with('purchaseBatch')
                ->when($this->search !== '', function ($query) {
                    $query->where(function ($query) {
                        $query->where('barcode', 'like', "%{$this->search}%")
                            ->orWhere('location', 'like', "%{$this->search}%")
                            ->orWhereHas('purchaseBatch', function ($batchQuery) {
                                $batchQuery->where('code', 'like', "%{$this->search}%");
                            });
                    });
                })
                ->when(
                    $this->filterCondition !== '',
                    fn ($query) => $query->where('condition', $this->filterCondition)
                )
                ->when(
                    $this->filterStatus !== '',
                    fn ($query) => $query->where('status', $this->filterStatus)
                )
                ->latest('id')
                ->paginate(15);
        }

        /**
         * Lima batch pembelian terbaru.
         *
         * @return Collection<int, PurchaseBatch>
         */
        #[Computed]
        public function batches(): Collection
        {
            return PurchaseBatch::query()
                ->whereHas('bookItems', function ($query) {
                    $query->where('book_id', $this->book->id);
                })
                ->withCount([
                    'bookItems' => fn ($query) => $query
                        ->where('book_id', $this->book->id),
                ])
                ->latest('id')
                ->limit(5)
                ->get();
        }

        public function openBatchForm(): void
        {
            $this->ensureStaff();

            $this->reset([
                'quantity',
                'supplier',
                'notes',
                'initialLocation',
            ]);

            $this->quantity = 1;
            $this->purchased_at = now()->toDateString();
            $this->initialCondition = 'baru';

            $this->resetValidation();

            Flux::modal('batch-form')->show();
        }

        /**
         * Membuat batch sekaligus seluruh eksemplar fisiknya.
         */
        public function createBatch(): void
        {
            $this->ensureStaff();

            $validated = $this->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:500'],
                'purchased_at' => ['required', 'date', 'before_or_equal:today'],
                'supplier' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'initialCondition' => ['required', Rule::in(BookItem::CONDITIONS)],
                'initialLocation' => ['nullable', 'string', 'max:255'],
            ]);

            try {
                $batchCode = DB::transaction(function () use ($validated) {
                    $book = Book::query()
                        ->lockForUpdate()
                        ->findOrFail($this->book->id);

                    $batch = PurchaseBatch::create([
                        'code' => 'PB-'.Str::upper((string) Str::ulid()),
                        'purchased_at' => $validated['purchased_at'],
                        'supplier' => $validated['supplier'] ?: null,
                        'notes' => $validated['notes'] ?: null,
                    ]);

                    for ($i = 1; $i <= (int) $validated['quantity']; $i++) {
                        BookItem::create([
                            'book_id' => $book->id,
                            'purchase_batch_id' => $batch->id,
                            'barcode' => 'BK-'.Str::upper((string) Str::ulid()),
                            'condition' => $validated['initialCondition'],
                            'status' => 'tersedia',
                            'location' => $validated['initialLocation'] ?: null,
                        ]);
                    }

                    activity()
                        ->causedBy(auth()->user())
                        ->performedOn($batch)
                        ->withProperties([
                            'kode_batch' => $batch->code,
                            'nama_buku' => $book->title,
                            'jumlah_eksemplar' => (int) $validated['quantity'],
                            'pemasok' => $batch->supplier,
                        ])
                        ->log('Mencatat batch pembelian buku');

                    return $batch->code;
                });

                $this->reset([
                    'quantity',
                    'supplier',
                    'notes',
                    'initialLocation',
                ]);

                $this->quantity = 1;
                $this->purchased_at = now()->toDateString();
                $this->initialCondition = 'baru';

                $this->resetPage();
                $this->resetValidation();

                unset($this->items, $this->stats, $this->batches);

                Flux::modal('batch-form')->close();

                Flux::toast(
                    text: __('inventory.batch_created', ['code' => $batchCode]),
                    variant: 'success'
                );
            } catch (\Throwable $e) {
                Log::error('Gagal membuat batch pembelian', [
                    'error' => $e->getMessage(),
                ]);

                Flux::toast(
                    text: __('inventory.batch_create_failed'),
                    variant: 'danger'
                );
            }
        }

        public function editItem(int $id): void
        {
            $this->ensureStaff();

            $item = BookItem::query()
                ->where('book_id', $this->book->id)
                ->findOrFail($id);

            if ($item->status === 'dipinjam') {
                Flux::toast(
                    text: __('inventory.item_borrowed_edit_error'),
                    variant: 'danger'
                );

                return;
            }

            $this->editingItemId = $item->id;
            $this->editCondition = $item->condition;
            $this->editLocation = $item->location ?? '';

            $this->resetValidation();

            Flux::modal('item-form')->show();
        }

        public function updateItem(): void
        {
            $this->ensureStaff();

            $validated = $this->validate([
                'editCondition' => [
                    'required',
                    Rule::in(BookItem::CONDITIONS),
                ],
                'editLocation' => ['nullable', 'string', 'max:255'],
            ]);

            try {
                $result = DB::transaction(function () use ($validated) {
                    $item = BookItem::query()
                        ->where('book_id', $this->book->id)
                        ->lockForUpdate()
                        ->findOrFail($this->editingItemId);

                    if ($item->status === 'dipinjam') {
                        return 'borrowed';
                    }

                    $oldCondition = $item->condition;
                    $oldLocation = $item->location;

                    $item->update([
                        'condition' => $validated['editCondition'],
                        'location' => $validated['editLocation'] ?: null,
                    ]);

                    activity()
                        ->causedBy(auth()->user())
                        ->performedOn($item)
                        ->withProperties([
                            'barcode' => $item->barcode,
                            'kondisi_sebelumnya' => $oldCondition,
                            'kondisi_baru' => $item->condition,
                            'lokasi_sebelumnya' => $oldLocation,
                            'lokasi_baru' => $item->location,
                        ])
                        ->log('Memperbarui data inventaris buku');

                    return 'success';
                });

                if ($result === 'borrowed') {
                    Flux::toast(
                        text: __('inventory.item_borrowed_edit_error'),
                        variant: 'danger'
                    );

                    return;
                }

                $this->reset([
                    'editingItemId',
                    'editLocation',
                ]);

                $this->editCondition = 'baik';

                $this->resetValidation();

                unset($this->items, $this->stats);

                Flux::modal('item-form')->close();

                Flux::toast(
                    text: __('inventory.item_updated'),
                    variant: 'success'
                );
            } catch (\Throwable $e) {
                Log::error('Gagal memperbarui inventaris buku', [
                    'item_id' => $this->editingItemId,
                    'error' => $e->getMessage(),
                ]);

                Flux::toast(
                    text: __('inventory.item_update_failed'),
                    variant: 'danger'
                );
            }
        }


    public function confirmDeleteItem(int $id): void
    {
        $this->ensureStaff();

        $item = BookItem::query()
            ->where('book_id', $this->book->id)
            ->findOrFail($id);

        if ($item->status === 'dipinjam') {
            Flux::toast(
                text: __('inventory.item_borrowed_edit_error'),
                variant: 'danger'
            );

            return;
        }

        $this->deletingItemId = $item->id;

        Flux::modal('confirm-delete-item')->show();
    }

    public function deleteItem(): void
    {
        $this->ensureStaff();

        try {
            $result = DB::transaction(function () {
                $item = BookItem::query()
                    ->where('book_id', $this->book->id)
                    ->lockForUpdate()
                    ->findOrFail($this->deletingItemId);

                // Tidak boleh menghapus eksemplar yang sedang dipinjam
                if ($item->status === 'dipinjam') {
                    return 'borrowed';
                }

                // Lindungi riwayat peminjaman
                if (Loan::where('book_item_id', $item->id)->exists()) {
                    return 'has_loans';
                }

                $batchId = $item->purchase_batch_id;
                $barcode = $item->barcode;

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($item)
                    ->withProperties([
                        'barcode' => $barcode,
                        'nama_buku' => $this->book->title,
                    ])
                    ->log('Menghapus satu eksemplar inventaris buku');

                $item->delete();

                // Hapus batch jika sudah tidak memiliki eksemplar
                if ($batchId) {
                    PurchaseBatch::query()
                        ->whereKey($batchId)
                        ->whereDoesntHave('bookItems')
                        ->delete();
                }

                return 'success';
            });

            if ($result === 'borrowed' || $result === 'has_loans') {
                Flux::modal('confirm-delete-item')->close();

                Flux::toast(
                    text: __('inventory.item_borrowed_edit_error'),
                    variant: 'danger'
                );

                return;
            }

            $this->reset('deletingItemId');

            $this->resetPage();

            unset(
                $this->items,
                $this->stats,
                $this->batches
            );

            Flux::modal('confirm-delete-item')->close();

            Flux::toast(
                text: 'Eksemplar berhasil dihapus.',
                variant: 'success'
            );

        } catch (\Throwable $e) {
            Log::error('Gagal menghapus eksemplar inventaris', [
                'item_id' => $this->deletingItemId,
                'error' => $e->getMessage(),
            ]);

            Flux::toast(
                text: 'Gagal menghapus eksemplar.',
                variant: 'danger'
            );
        }
    }

    };

    ?>

    <div class="space-y-6">

        {{-- HEADER --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="space-y-1">
                <flux:heading size="xl">
                    {{ __('inventory.title') }}
                </flux:heading>

                <flux:text>
                    {{ __('inventory.subtitle') }}
                </flux:text>
            </div>

            <div class="flex items-center gap-2">
            {{-- TOMBOL KEMBALI --}}
            <flux:button
                variant="ghost"
                icon="arrow-left"
                :href="url('/books')"
            >
                {{ __('inventory.back_to_books') }}
            </flux:button>

            {{-- TAMBAH BATCH --}}
            <flux:button
                variant="primary"
                icon="plus"
                wire:click="openBatchForm"
            >
                {{ __('inventory.add_batch') }}
            </flux:button>
        </div>
        </div>

        {{-- INFORMASI BUKU --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon name="book-open" class="size-6 text-zinc-600 dark:text-zinc-300" />
                </div>

                <div class="min-w-0 flex-1">
                    <flux:heading size="lg">
                        {{ $book->title }}
                    </flux:heading>

                    <flux:text class="mt-1">
                        {{ $book->author }} · {{ $book->publisher ?: '-' }}
                    </flux:text>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <flux:badge color="zinc">
                            {{ __('inventory.total_copies') }}:
                            {{ number_format($this->stats['total']) }}
                        </flux:badge>
                    </div>
                </div>
            </div>
        </div>

        {{-- STATISTIK --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('inventory.total_copies') }}</flux:text>
                    <flux:icon name="book-open" class="size-5 text-zinc-400" />
                </div>

                <flux:heading size="2xl" class="mt-3">
                    {{ number_format($this->stats['total']) }}
                </flux:heading>

                <flux:text size="xs" class="mt-1">
                    {{ __('inventory.all_inventory_items') }}
                </flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('inventory.borrowable') }}</flux:text>
                    <flux:icon name="check-circle" class="size-5 text-green-500" />
                </div>

                <flux:heading size="2xl" class="mt-3 text-green-600">
                    {{ number_format($this->stats['borrowable']) }}
                </flux:heading>

                <flux:text size="xs" class="mt-1">
                    {{ __('inventory.good_condition') }}
                </flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('inventory.currently_borrowed') }}</flux:text>
                    <flux:icon name="book-open" class="size-5 text-blue-500" />
                </div>

                <flux:heading size="2xl" class="mt-3 text-blue-600">
                    {{ number_format($this->stats['borrowed']) }}
                </flux:heading>

                <flux:text size="xs" class="mt-1">
                    {{ __('inventory.active_loans') }}
                </flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('inventory.damaged') }}</flux:text>
                </div>

                <flux:heading size="2xl" class="mt-3 text-red-600">
                    {{ number_format($this->stats['damaged']) }}
                </flux:heading>

                <flux:text size="xs" class="mt-1">
                    {{ __('inventory.damaged_items') }}
                </flux:text>
            </div>

        </div>

        {{-- SCAN BARCODE --}}
        <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex items-center gap-3">
                <div class="flex size-11 items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
                </div>

                <div>
                    <flux:heading size="lg">
                        {{ __('inventory.scan_barcode') }}
                    </flux:heading>

                    <flux:text size="sm">
                        {{ __('inventory.scan_barcode_description') }}
                    </flux:text>
                </div>
            </div>

            <form wire:submit="findBarcode" class="flex flex-col gap-3 sm:flex-row">

                <div class="flex-1">
                    <flux:input
                        wire:model="barcodeInput"
                        placeholder="{{ __('inventory.scan_barcode_placeholder') }}"
                        autofocus
                    />
                </div>

                <flux:button
                    type="submit"
                    variant="primary"
                    icon="magnifying-glass"
                    wire:loading.attr="disabled"
                    wire:target="findBarcode"
                >
                    {{ __('inventory.search_barcode') }}
                </flux:button>

            </form>

            <flux:text size="xs" class="text-zinc-500">
                {{ __('inventory.scan_barcode_help') }}
            </flux:text>

            {{-- HASIL SCAN --}}
            @if ($this->scannedItem)

                <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900 dark:bg-green-950/30">

                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">

                        <div class="flex items-center gap-2">
                            <flux:icon name="check-circle" class="size-5 text-green-600" />

                            <flux:heading size="sm" class="text-green-700 dark:text-green-400">
                                {{ __('inventory.barcode_found') }}
                            </flux:heading>
                        </div>

                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="x-mark"
                            wire:click="clearBarcodeResult"
                        >
                            {{ __('inventory.clear_scan') }}
                        </flux:button>

                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.book_title') }}
                            </flux:text>

                            <flux:text class="mt-1 font-medium">
                                {{ $this->scannedItem->book->title }}
                            </flux:text>
                        </div>

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.barcode') }}
                            </flux:text>

                            <flux:text class="mt-1 font-mono font-medium">
                                {{ $this->scannedItem->barcode }}
                            </flux:text>
                        </div>

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.condition') }}
                            </flux:text>

                            <div class="mt-1">
                                <flux:badge color="green" size="sm">
                                    {{ __('inventory.conditions.' . $this->scannedItem->condition) }}
                                </flux:badge>
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.status') }}
                            </flux:text>

                            <div class="mt-1">
                                @if ($this->scannedItem->status === 'tersedia')
                                    <flux:badge color="green" size="sm">
                                        {{ __('inventory.available') }}
                                    </flux:badge>
                                @else
                                    <flux:badge color="blue" size="sm">
                                        {{ __('inventory.borrowed') }}
                                    </flux:badge>
                                @endif
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.location') }}
                            </flux:text>

                            <flux:text class="mt-1">
                                {{ $this->scannedItem->location ?: '-' }}
                            </flux:text>
                        </div>

                        <div>
                            <flux:text size="xs">
                                {{ __('inventory.batch') }}
                            </flux:text>

                            <flux:text class="mt-1 font-mono">
                                {{ $this->scannedItem->purchaseBatch?->code ?? '-' }}
                            </flux:text>
                        </div>

                    </div>

                    @if ($this->scannedItem->book_id !== $book->id)

                        <div class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 p-3 dark:border-yellow-900 dark:bg-yellow-950/30">
                            <flux:text size="sm" class="text-yellow-800 dark:text-yellow-300">
                                {{ __('inventory.barcode_other_book') }}
                            </flux:text>
                        </div>

                    @endif

                </div>

            @endif

        </div>

        {{-- DAFTAR INVENTARIS --}}
        <div class="space-y-4">

            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <flux:heading size="lg">
                        {{ __('inventory.item_list') }}
                    </flux:heading>

                    <flux:text size="sm" class="mt-1">
                        {{ __('inventory.item_list_description') }}
                    </flux:text>
                </div>
            </div>

            {{-- PENCARIAN DAN FILTER --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[1fr_220px_190px]">

                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        :placeholder="__('inventory.search_placeholder')"
                    />

                    <flux:select wire:model.live="filterCondition">
                        <flux:select.option value="">
                            {{ __('inventory.all_conditions') }}
                        </flux:select.option>

                        @foreach (BookItem::CONDITIONS as $condition)
                            <flux:select.option value="{{ $condition }}">
                                {{ __('inventory.conditions.' . $condition) }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="filterStatus">
                        <flux:select.option value="">
                            {{ __('inventory.all_statuses') }}
                        </flux:select.option>

                        <flux:select.option value="tersedia">
                            {{ __('inventory.available') }}
                        </flux:select.option>

                        <flux:select.option value="dipinjam">
                            {{ __('inventory.borrowed') }}
                        </flux:select.option>
                    </flux:select>

                </div>
            </div>

            {{-- TABEL INVENTARIS --}}
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">

                        <thead class="bg-zinc-50 dark:bg-zinc-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.book_title') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.author') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.barcode') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.batch') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.condition') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.status') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.location') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium">
                                    {{ __('inventory.actions') }}
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                            @forelse ($this->items as $item)

                                <tr wire:key="inventory-item-{{ $item->id }}">

                                    <td class="px-4 py-4">
                                        <div class="min-w-40">
                                            <div class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                                {{ $book->title }}
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-4">
                                        <span class="rounded-md bg-zinc-100 px-2 py-1 font-mono text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                            {{ $book->author }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4">
                                        <span class="rounded-md bg-zinc-100 px-2 py-1 font-mono text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                            {{ $item->barcode }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4">
                                        <flux:badge size="sm" color="zinc">
                                            {{ $item->purchaseBatch?->code ?? '-' }}
                                        </flux:badge>
                                    </td>

                                    <td class="px-4 py-4 text-center">
                                        @php
                                            $conditionColor = match ($item->condition) {
                                                'baru', 'baik' => 'green',
                                                'rusak_ringan' => 'yellow',
                                                'rusak_berat' => 'red',
                                                default => 'zinc',
                                            };
                                        @endphp

                                        <flux:badge
                                            size="sm"
                                            color="{{ $conditionColor }}"
                                        >
                                            {{ __('inventory.conditions.' . $item->condition) }}
                                        </flux:badge>
                                    </td>

                                    <td class="px-4 py-4 text-center">
                                        @if ($item->status === 'tersedia')
                                            <flux:badge color="green" size="sm">
                                                {{ __('inventory.available') }}
                                            </flux:badge>
                                        @else
                                            <flux:badge color="blue" size="sm">
                                                {{ __('inventory.borrowed') }}
                                            </flux:badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-4 text-zinc-600 dark:text-zinc-400">
                                        {{ $item->location ?: '-' }}
                                    </td>

                                    <td class="px-4 py-4 text-right">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil-square"
                                            :disabled="$item->status === 'dipinjam'"
                                            wire:click="editItem({{ $item->id }})"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            color="danger"
                                            icon="trash"
                                            :disabled="$item->status === 'dipinjam'"
                                            wire:click="confirmDeleteItem({{ $item->id }})"
                                        />
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center gap-2">\

                                            <flux:heading size="sm">
                                                {{ __('inventory.empty_items') }}
                                            </flux:heading>

                                            <flux:text size="xs">
                                                {{ __('inventory.no_matching_items') }}
                                            </flux:text>
                                        </div>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>
                </div>

                {{-- PAGINATION --}}
                @if ($this->items->hasPages())
                    <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                        {{ $this->items->links() }}
                    </div>
                @endif

            </div>

        </div>

        {{-- RIWAYAT BATCH --}}
        <div class="space-y-4">

            <div>
                <flux:heading size="lg">
                    {{ __('inventory.batch_history') }}
                </flux:heading>

                <flux:text size="sm" class="mt-1">
                    {{ __('inventory.latest_batch_history') }}
                </flux:text>
            </div>

            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">

                        <thead class="bg-zinc-50 dark:bg-zinc-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                                    {{ __('inventory.batch_code') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                                    {{ __('inventory.date') }}
                                </th>

                                <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-300">
                                    {{ __('inventory.supplier') }}
                                </th>

                                <th class="px-4 py-3 text-center font-medium text-zinc-600 dark:text-zinc-300">
                                    {{ __('inventory.item_count') }}
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                            @forelse ($this->batches as $batch)

                                <tr wire:key="batch-{{ $batch->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">

                                    <td class="px-4 py-4 font-mono text-xs">
                                        {{ $batch->code }}
                                    </td>

                                    <td class="px-4 py-4 text-zinc-600 dark:text-zinc-400">
                                        {{ $batch->purchased_at?->format('d/m/Y') ?? '-' }}
                                    </td>

                                    <td class="px-4 py-4 text-zinc-600 dark:text-zinc-400">
                                        {{ $batch->supplier ?: '-' }}
                                    </td>

                                    <td class="px-4 py-4 text-center">
                                        <flux:badge color="zinc">
                                            {{ $batch->book_items_count }}
                                        </flux:badge>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-zinc-500">
                                        {{ __('inventory.empty_batches') }}
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>
                </div>

            </div>

        </div>

        {{-- MODAL TAMBAH BATCH --}}
        <flux:modal name="batch-form" class="md:w-[36rem]">

            <form wire:submit="createBatch" class="space-y-5">

                <div>
                    <flux:heading size="lg">
                        {{ __('inventory.add_batch') }}
                    </flux:heading>

                    <flux:text size="sm" class="mt-1">
                        {{ __('inventory.batch_description') }}
                    </flux:text>
                </div>

                <flux:input
                    wire:model="quantity"
                    type="number"
                    min="1"
                    max="500"
                    :label="__('inventory.quantity')"
                />

                <flux:input
                    wire:model="purchased_at"
                    type="date"
                    :label="__('inventory.purchase_date')"
                />

                <flux:input
                    wire:model="supplier"
                    :label="__('inventory.supplier')"
                    :placeholder="__('inventory.supplier_placeholder')"
                />

                <flux:select
                    wire:model="initialCondition"
                    :label="__('inventory.initial_condition')"
                >
                    @foreach (BookItem::CONDITIONS as $condition)
                        <flux:select.option value="{{ $condition }}">
                            {{ __('inventory.conditions.' . $condition) }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="initialLocation"
                    :label="__('inventory.storage_location')"
                    :placeholder="__('inventory.location_example_a')"
                />

                <flux:textarea
                    wire:model="notes"
                    :label="__('inventory.purchase_notes')"
                    rows="3"
                />

                <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">

                    <flux:modal.close>
                        <flux:button variant="ghost">
                            {{ __('inventory.cancel') }}
                        </flux:button>
                    </flux:modal.close>

                    <flux:button
                        type="submit"
                        variant="primary"
                        wire:loading.attr="disabled"
                        wire:target="createBatch"
                    >
                        <span wire:loading.remove wire:target="createBatch">
                            {{ __('inventory.save_batch') }}
                        </span>

                        <span wire:loading wire:target="createBatch">
                            {{ __('inventory.saving') }}
                        </span>
                    </flux:button>

                </div>

            </form>

        </flux:modal>

        {{-- MODAL EDIT ITEM --}}
        <flux:modal name="item-form" class="md:w-[32rem]">

            <form wire:submit="updateItem" class="space-y-5">

                <div>
                    <flux:heading size="lg">
                        {{ __('inventory.edit_item_title') }}
                    </flux:heading>

                    <flux:text size="sm" class="mt-1">
                        {{ $book->title }}
                    </flux:text>
                </div>

                <flux:select
                    wire:model="editCondition"
                    :label="__('inventory.book_condition')"
                >
                    @foreach (BookItem::CONDITIONS as $condition)
                        <flux:select.option value="{{ $condition }}">
                            {{ __('inventory.conditions.' . $condition) }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="editLocation"
                    :label="__('inventory.storage_location')"
                    :placeholder="__('inventory.location_example_b')"
                />

                <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">

                    <flux:modal.close>
                        <flux:button variant="ghost">
                            {{ __('inventory.cancel') }}
                        </flux:button>
                    </flux:modal.close>

                    <flux:button
                        type="submit"
                        variant="primary"
                        wire:loading.attr="disabled"
                        wire:target="updateItem"
                    >
                        {{ __('inventory.save_changes') }}
                    </flux:button>

                </div>

            </form>

        </flux:modal>
        {{-- MODAL HAPUS EKSEMPLAR --}}
        <flux:modal name="confirm-delete-item" class="min-w-[22rem]">
            <div class="space-y-6">

                <div>
                    <flux:heading size="lg">
                        Hapus Eksemplar?
                    </flux:heading>

                    <flux:text class="mt-2">
                        Eksemplar dengan barcode berikut akan dihapus secara permanen.
                    </flux:text>

                    @if ($deletingItemId)
                        <div class="mt-3 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800">
                            <flux:text class="font-mono">
                                {{ BookItem::find($deletingItemId)?->barcode ?? '-' }}
                            </flux:text>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">
                            {{ __('inventory.cancel') }}
                        </flux:button>
                    </flux:modal.close>

                    <flux:button
                        variant="danger"
                        wire:click="deleteItem"
                        wire:loading.attr="disabled"
                    >
                        Hapus Eksemplar
                    </flux:button>
                </div>

            </div>
        </flux:modal>

    </div>

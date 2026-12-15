<?php

use App\Models\Book;
use App\Models\BookItem;
use App\Models\PurchaseBatch;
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

    #[Url]
    public string $search = '';

    #[Url]
    public string $filterCondition = '';

    #[Url]
    public string $filterStatus = '';

    // Form batch pembelian
    public ?int $book_id = null;

    public int $quantity = 1;

    public string $purchased_at = '';

    public string $supplier = '';

    public string $notes = '';

    public string $initialCondition = 'baru';

    public string $initialLocation = '';

    // Form edit item
    public ?int $editingItemId = null;

    public string $editCondition = 'baik';

    public string $editLocation = '';

    public function mount(): void
    {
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
        return [
            'total' => BookItem::query()->count(),

            'borrowable' => BookItem::borrowable()->count(),

            'borrowed' => BookItem::query()
                ->where('status', 'dipinjam')
                ->count(),

            'damaged' => BookItem::query()
                ->whereIn('condition', [
                    'rusak_ringan',
                    'rusak_berat',
                ])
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
            ->with(['book.category', 'purchaseBatch'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where(
                        'barcode',
                        'like',
                        "%{$this->search}%"
                    )
                        ->orWhere(
                            'location',
                            'like',
                            "%{$this->search}%"
                        )
                        ->orWhereHas('book', function ($bookQuery) {
                            $bookQuery->where(
                                'title',
                                'like',
                                "%{$this->search}%"
                            );
                        })
                        ->orWhereHas(
                            'purchaseBatch',
                            function ($batchQuery) {
                                $batchQuery->where(
                                    'code',
                                    'like',
                                    "%{$this->search}%"
                                );
                            }
                        );
                });
            })
            ->when(
                $this->filterCondition !== '',
                fn ($query) => $query->where(
                    'condition',
                    $this->filterCondition
                )
            )
            ->when(
                $this->filterStatus !== '',
                fn ($query) => $query->where(
                    'status',
                    $this->filterStatus
                )
            )
            ->latest('id')
            ->paginate(15);
    }

    /**
     * Daftar judul buku untuk form pembelian.
     *
     * @return Collection<int, Book>
     */
    #[Computed]
    public function books(): Collection
    {
        return Book::query()
            ->orderBy('title')
            ->get(['id', 'title', 'author']);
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
            ->withCount('bookItems')
            ->latest('id')
            ->limit(5)
            ->get();
    }

    // Membuka form batch pembelian
    public function openBatchForm(): void
    {
        $this->ensureStaff();

        $this->reset([
            'book_id',
            'quantity',
            'supplier',
            'notes',
            'initialLocation',
        ]);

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
            'book_id' => [
                'required',
                'integer',
                Rule::exists('books', 'id'),
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:500',
            ],
            'purchased_at' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'supplier' => [
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'initialCondition' => [
                'required',
                Rule::in(BookItem::CONDITIONS),
            ],
            'initialLocation' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        try {
            $batchCode = DB::transaction(function () use ($validated) {
                $book = Book::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $validated['book_id']);

                // Membuat identitas batch unik.
                $batch = PurchaseBatch::create([
                    'code' => 'PB-'.Str::upper((string) Str::ulid()),
                    'purchased_at' => $validated['purchased_at'],
                    'supplier' => $validated['supplier'] ?: null,
                    'notes' => $validated['notes'] ?: null,
                ]);

                // Membuat item fisik berdasarkan jumlah pembelian.
                for (
                    $i = 1;
                    $i <= (int) $validated['quantity'];
                    $i++
                ) {
                    BookItem::create([
                        'book_id' => $book->id,
                        'purchase_batch_id' => $batch->id,

                        // Setiap item memiliki barcode unik.
                        'barcode' => 'BK-'.Str::upper(
                            (string) Str::ulid()
                        ),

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
                'book_id',
                'quantity',
                'supplier',
                'notes',
                'initialLocation',
            ]);

            $this->purchased_at = now()->toDateString();
            $this->initialCondition = 'baru';

            $this->resetPage();
            $this->resetValidation();

            unset(
                $this->items,
                $this->stats,
                $this->batches
            );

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

    // Membuka form edit kondisi dan lokasi item.
    public function editItem(int $id): void
    {
        $this->ensureStaff();

        $item = BookItem::query()->findOrFail($id);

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

    // Menyimpan perubahan kondisi dan lokasi.
    public function updateItem(): void
    {
        $this->ensureStaff();

        $validated = $this->validate([
            'editCondition' => [
                'required',
                Rule::in(BookItem::CONDITIONS),
            ],
            'editLocation' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $item = BookItem::query()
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
};

?>

<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <flux:heading size="xl">
                {{ __('inventory.title') }}
            </flux:heading>

            <flux:text class="mt-1">
                {{ __('inventory.subtitle') }}
            </flux:text>
        </div>

        <flux:button
            variant="primary"
            icon="plus"
            wire:click="openBatchForm"
        >
            {{ __('inventory.add_batch') }}
        </flux:button>
    </div>

    {{-- STATISTIK --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>{{ __('inventory.total_copies') }}</flux:text>

            <flux:heading size="2xl" class="mt-2">
                {{ number_format($this->stats['total']) }}
            </flux:heading>

            <flux:text size="xs" class="mt-1">
                {{ __('inventory.all_inventory_items') }}
            </flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>{{ __('inventory.borrowable') }}</flux:text>

            <flux:heading size="2xl" class="mt-2 text-green-600">
                {{ number_format($this->stats['borrowable']) }}
            </flux:heading>

            <flux:text size="xs" class="mt-1">
                {{ __('inventory.good_condition') }}
            </flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>{{ __('inventory.currently_borrowed') }}</flux:text>

            <flux:heading size="2xl" class="mt-2">
                {{ number_format($this->stats['borrowed']) }}
            </flux:heading>

            <flux:text size="xs" class="mt-1">
                {{ __('inventory.active_loans') }}
            </flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>{{ __('inventory.damaged') }}</flux:text>

            <flux:heading size="2xl" class="mt-2 text-red-600">
                {{ number_format($this->stats['damaged']) }}
            </flux:heading>

            <flux:text size="xs" class="mt-1">
                {{ __('inventory.damaged_items') }}
            </flux:text>
        </div>

    </div>

    {{-- DAFTAR INVENTARIS --}}
    <div class="space-y-4">

        <flux:heading size="lg">
            {{ __('inventory.item_list') }}
        </flux:heading>

        {{-- PENCARIAN DAN FILTER --}}
        <div class="flex flex-col gap-3 lg:flex-row">

            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                :placeholder="__('inventory.search_placeholder')"
                class="flex-1"
            />

            <flux:select
                wire:model.live="filterCondition"
                class="lg:w-52"
            >
                <flux:select.option value="">
                    {{ __('inventory.all_conditions') }}
                </flux:select.option>

                @foreach (\App\Models\BookItem::CONDITIONS as $condition)
                    <flux:select.option value="{{ $condition }}">
                        {{ __('inventory.conditions.' . $condition) }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:select
                wire:model.live="filterStatus"
                class="lg:w-48"
            >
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

        {{-- TABEL INVENTARIS --}}
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">

            <table class="w-full text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.book_title') }}</th>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.barcode') }}</th>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.batch') }}</th>
                        <th class="px-4 py-3 text-center font-medium">{{ __('inventory.condition') }}</th>
                        <th class="px-4 py-3 text-center font-medium">{{ __('inventory.status') }}</th>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.location') }}</th>
                        <th class="px-4 py-3 text-right font-medium">{{ __('inventory.actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                    @forelse ($this->items as $item)

                        <tr wire:key="inventory-item-{{ $item->id }}">

                            <td class="px-4 py-3">
                                <div class="font-medium">
                                    {{ $item->book->title }}
                                </div>

                                <div class="text-xs text-zinc-500">
                                    {{ $item->book->author }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <span class="font-mono text-xs">
                                    {{ $item->barcode }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <flux:badge size="sm">
                                    {{ $item->purchaseBatch?->code ?? '-' }}
                                </flux:badge>
                            </td>

                            <td class="px-4 py-3 text-center">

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

                            <td class="px-4 py-3 text-center">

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

                            <td class="px-4 py-3">
                                {{ $item->location ?: '-' }}
                            </td>

                            <td class="px-4 py-3 text-right">

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil-square"
                                    :disabled="$item->status === 'dipinjam'"
                                    wire:click="editItem({{ $item->id }})"
                                />

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="7"
                                class="px-4 py-10 text-center text-zinc-500"
                            >
                                {{ __('inventory.empty_items') }}
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div>
            {{ $this->items->links() }}
        </div>

    </div>

    {{-- RIWAYAT BATCH PEMBELIAN --}}
    <div class="space-y-4">

        <flux:heading size="lg">
            {{ __('inventory.batch_history') }}
        </flux:heading>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">

            <table class="w-full text-sm">

                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.batch_code') }}</th>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.date') }}</th>
                        <th class="px-4 py-3 text-left font-medium">{{ __('inventory.supplier') }}</th>
                        <th class="px-4 py-3 text-center font-medium">{{ __('inventory.item_count') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                    @forelse ($this->batches as $batch)

                        <tr wire:key="batch-{{ $batch->id }}">

                            <td class="px-4 py-3 font-mono text-xs">
                                {{ $batch->code }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $batch->purchased_at?->format('d/m/Y') ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $batch->supplier ?: '-' }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                {{ $batch->book_items_count }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('inventory.empty_batches') }}
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- MODAL TAMBAH BATCH --}}
    <flux:modal name="batch-form" class="md:w-[36rem]">

        <form wire:submit="createBatch" class="space-y-5">

            <flux:heading size="lg">
                {{ __('inventory.add_batch') }}
            </flux:heading>

            <flux:text>
                {{ __('inventory.batch_description') }}
            </flux:text>

            <flux:select
                wire:model="book_id"
                :label="__('inventory.book_title')"
                :placeholder="__('inventory.select_book')"
            >

                @foreach ($this->books as $book)

                    <flux:select.option value="{{ $book->id }}">
                        {{ $book->title }} - {{ $book->author }}
                    </flux:select.option>

                @endforeach

            </flux:select>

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

                @foreach (\App\Models\BookItem::CONDITIONS as $condition)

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

            <div class="flex justify-end gap-2">

                <flux:modal.close>
                    <flux:button variant="ghost">
                        {{ __('inventory.cancel') }}
                    </flux:button>
                </flux:modal.close>

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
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

            <flux:heading size="lg">
                {{ __('inventory.edit_item_title') }}
            </flux:heading>

            <flux:select
                wire:model="editCondition"
                :label="__('inventory.book_condition')"
            >

                @foreach (\App\Models\BookItem::CONDITIONS as $condition)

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

            <div class="flex justify-end gap-2">

                <flux:modal.close>
                    <flux:button variant="ghost">
                        {{ __('inventory.cancel') }}
                    </flux:button>
                </flux:modal.close>

                <flux:button
                    type="submit"
                    variant="primary"
                >
                    {{ __('inventory.save_changes') }}
                </flux:button>

            </div>

        </form>

    </flux:modal>

</div>

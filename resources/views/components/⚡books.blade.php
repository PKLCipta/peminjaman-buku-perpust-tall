
<?php

use App\Models\Book;
use App\Models\BookItem;
use App\Models\Category;
use App\Models\PurchaseBatch;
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
    public ?int $filterCategory = null;

    public ?int $bookId = null;

    public string $title = '';

    public string $author = '';

    public string $publisher = '';

    public ?int $category_id = null;

    public ?int $published_year = null;

    // Data inventaris awal
    public int $quantity = 1;

    public string $purchased_at = '';

    public string $supplier = '';

    public string $notes = '';

    public string $initialCondition = 'baru';

    public string $initialLocation = '';

    private const FIELDS = [
        'bookId',
        'title',
        'author',
        'publisher',
        'category_id',
        'published_year',
    ];

    public function mount(): void
    {
        $this->purchased_at = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterCategory(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function books()
    {
        return Book::query()
            ->with('category')
            ->withCount([
                'bookItems as total_eksemplar',
                'bookItems as eksemplar_tersedia' => fn ($query) => $query->borrowable(),
                'bookItems as eksemplar_dipinjam' => fn ($query) => $query
                    ->where('status', 'dipinjam'),
            ])
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query->where('title', 'like', "%{$this->search}%")
                        ->orWhere('author', 'like', "%{$this->search}%")
                        ->orWhere('publisher', 'like', "%{$this->search}%");
                });
            })
            ->when(
                $this->filterCategory,
                fn ($query) => $query->where(
                    'category_id',
                    $this->filterCategory
                )
            )
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get();
    }

    // Membuka modal tambah buku
    public function create(): void
    {
        $this->reset(self::FIELDS);

        $this->quantity = 1;
        $this->purchased_at = now()->toDateString();
        $this->supplier = '';
        $this->notes = '';
        $this->initialCondition = 'baru';
        $this->initialLocation = '';

        $this->resetValidation();

        Flux::modal('book-form')->show();
    }

    // Membuka modal edit buku
    public function edit(int $id): void
    {
        $book = Book::findOrFail($id);

        $this->resetValidation();

        $this->bookId = $book->id;
        $this->title = $book->title;
        $this->author = $book->author;
        $this->publisher = $book->publisher;
        $this->category_id = $book->category_id;
        $this->published_year = $book->published_year;

        Flux::modal('book-form')->show();
    }

    // Menyimpan buku sekaligus inventaris awal
    public function save(): void
    {
        $isCreating = $this->bookId === null;

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id'),
            ],
            'published_year' => [
                'required',
                'integer',
                'min:1000',
                'max:'.date('Y'),
            ],
        ];

        // Validasi inventaris hanya saat menambahkan buku baru
        if ($isCreating) {
            $rules = array_merge($rules, [
                'quantity' => ['required', 'integer', 'min:1', 'max:500'],
                'purchased_at' => [
                    'required',
                    'date',
                    'before_or_equal:today',
                ],
                'supplier' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:1000'],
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
        }

        $validated = $this->validate($rules);

        try {
            DB::transaction(function () use ($validated, $isCreating) {

                if ($isCreating) {
                    // 1. Membuat data buku
                    $book = Book::create([
                        'title' => $validated['title'],
                        'author' => $validated['author'],
                        'publisher' => $validated['publisher'],
                        'category_id' => $validated['category_id'],
                        'published_year' => $validated['published_year'],
                    ]);

                    // 2. Membuat batch pembelian
                    $batch = PurchaseBatch::create([
                        'code' => 'PB-'.Str::upper((string) Str::ulid()),
                        'purchased_at' => $validated['purchased_at'],
                        'supplier' => $validated['supplier'] ?: null,
                        'notes' => $validated['notes'] ?: null,
                    ]);

                    // 3. Membuat eksemplar fisik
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

                    // Log aktivitas penambahan buku
                    activity()
                        ->causedBy(auth()->user())
                        ->performedOn($book)
                        ->withProperties([
                            'nama_buku' => $book->title,
                            'penulis' => $book->author,
                            'kategori' => $book->category->name,
                            'jumlah_eksemplar' => (int) $validated['quantity'],
                            'kode_batch' => $batch->code,
                        ])
                        ->log("Menambahkan buku {$book->title} beserta inventaris awal");

                } else {
                    // Edit hanya mengubah informasi buku
                    $book = Book::lockForUpdate()
                        ->findOrFail($this->bookId);

                    $book->update([
                        'title' => $validated['title'],
                        'author' => $validated['author'],
                        'publisher' => $validated['publisher'],
                        'category_id' => $validated['category_id'],
                        'published_year' => $validated['published_year'],
                    ]);

                    $book->load('category');

                    activity()
                        ->causedBy(auth()->user())
                        ->performedOn($book)
                        ->withProperties([
                            'nama_buku' => $book->title,
                            'penulis' => $book->author,
                            'kategori' => $book->category->name,
                        ])
                        ->log("Mengubah data buku {$book->title}");
                }
            });

            $this->reset(self::FIELDS);

            $this->quantity = 1;
            $this->purchased_at = now()->toDateString();
            $this->supplier = '';
            $this->notes = '';
            $this->initialCondition = 'baru';
            $this->initialLocation = '';

            $this->resetValidation();

            unset($this->books);

            Flux::modal('book-form')->close();

            Flux::toast(
                text: __('books.saved'),
                variant: 'success'
            );

        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan data buku: '.$e->getMessage());

            Flux::toast(
                text: __('books.save_error'),
                variant: 'danger'
            );
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->bookId = $id;

        Flux::modal('confirm-delete-book')->show();
    }


    public function delete(): void
    {
        try {
            $result = DB::transaction(function () {
                $book = Book::with('category')
                    ->lockForUpdate()
                    ->findOrFail($this->bookId);

                // Lindungi buku yang memiliki riwayat peminjaman
                if ($book->loans()->exists()) {
                    return 'has_loans';
                }

                // Ambil ID batch yang terkait dengan buku
                $batchIds = $book->bookItems()
                    ->pluck('purchase_batch_id')
                    ->filter()
                    ->unique()
                    ->values();

                // Catat aktivitas sebelum menghapus data
                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($book)
                    ->withProperties([
                        'nama_buku' => $book->title,
                        'penulis' => $book->author,
                        'kategori' => $book->category?->name,
                        'jumlah_inventaris_dihapus' => $book->bookItems()->count(),
                    ])
                    ->log("Menghapus buku {$book->title} beserta inventarisnya");

                // Hapus seluruh eksemplar buku
                $book->bookItems()->delete();

                // Hapus batch yang sudah tidak memiliki eksemplar
                if ($batchIds->isNotEmpty()) {
                    PurchaseBatch::query()
                        ->whereIn('id', $batchIds)
                        ->whereDoesntHave('bookItems')
                        ->delete();
                }

                // Hapus buku utama
                $book->delete();

                return 'success';
            });

            $this->reset('bookId');

            Flux::modal('confirm-delete-book')->close();

            if ($result === 'has_loans') {
                Flux::toast(
                    text: __('books.cannot_delete_loans'),
                    variant: 'danger'
                );

                return;
            }

            unset($this->books);

            Flux::toast(
                text: __('books.deleted'),
                variant: 'success'
            );

        } catch (\Throwable $e) {
            Log::error('Gagal menghapus data buku', [
                'book_id' => $this->bookId,
                'error' => $e->getMessage(),
            ]);

            Flux::toast(
                text: __('books.delete_error'),
                variant: 'danger'
            );
        }
    }

};

?>

<div>
    {{-- HEADER --}}
    <div class="mb-6 flex items-center justify-between">
        <flux:heading size="xl">
            {{ __('books.title') }}
        </flux:heading>

        <flux:button variant="primary" icon="plus" wire:click="create">
            {{ __('books.add') }}
        </flux:button>
    </div>

    {{-- SEARCH DAN FILTER --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('books.search')"
            class="flex-1"
        />

        <flux:select wire:model.live="filterCategory" class="sm:w-56">
            <flux:select.option value="">
                {{ __('books.all_categories') }}
            </flux:select.option>

            @foreach ($this->categories as $category)
                <flux:select.option value="{{ $category->id }}">
                    {{ $category->name }}
                </flux:select.option>
            @endforeach
        </flux:select>
    </div>

    {{-- TABEL BUKU --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left font-medium">{{ __('books.table_title') }}</th>
                    <th class="px-4 py-3 text-left font-medium">{{ __('books.table_author') }}</th>
                    <th class="px-4 py-3 text-left font-medium">{{ __('books.table_publisher') }}</th>
                    <th class="px-4 py-3 text-left font-medium">{{ __('books.table_category') }}</th>
                    <th class="px-4 py-3 text-left font-medium">{{ __('books.table_year') }}</th>
                    <th class="px-4 py-3 text-center font-medium">{{ __('books.table_status') }}</th>
                    <th class="px-4 py-3 text-center font-medium">{{ __('books.total_copies') }}</th>
                    <th class="px-4 py-3 text-center font-medium">{{ __('books.available_copies') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('books.actions') }}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->books as $book)
                    <tr wire:key="book-{{ $book->id }}">
                        <td class="px-4 py-3 font-medium">{{ $book->title }}</td>

                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $book->author }}
                        </td>

                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $book->publisher }}
                        </td>

                        <td class="px-4 py-3">
                            <flux:badge size="sm">
                                {{ $book->category?->name ?? '-' }}
                            </flux:badge>
                        </td>

                        <td class="px-4 py-3">{{ $book->published_year }}</td>

                        <td class="px-4 py-3 text-center">
                            @if ($book->total_eksemplar === 0)
                                <flux:badge color="zinc">
                                    {{ __('books.no_inventory') }}
                                </flux:badge>
                            @elseif ($book->eksemplar_tersedia > 0)
                                <flux:badge color="green">
                                    {{ __('books.available') }}
                                </flux:badge>
                            @elseif ($book->eksemplar_dipinjam > 0)
                                <flux:badge color="blue">
                                    {{ __('books.being_borrowed') }}
                                </flux:badge>
                            @else
                                <flux:badge color="red">
                                    {{ __('books.not_borrowable') }}
                                </flux:badge>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-center">
                            {{ $book->total_eksemplar }}
                        </td>

                        <td class="px-4 py-3 text-center">
                            {{ $book->eksemplar_tersedia }}
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <flux:button
                                    size="sm"
                                    icon="pencil-square"
                                    variant="ghost"
                                    wire:click="edit({{ $book->id }})"
                                />

                                <flux:button
                                    size="sm"
                                    icon="archive-box"
                                    variant="ghost"
                                    :href="route('books.items', $book)"
                                    wire:navigate
                                    :tooltip="__('books.manage_items')"
                                />

                                <flux:button
                                    size="sm"
                                    icon="trash"
                                    variant="ghost"
                                    color="danger"
                                    wire:click="confirmDelete({{ $book->id }})"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-zinc-500">
                            {{ __('books.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-4">
        {{ $this->books->links() }}
    </div>

    {{-- MODAL TAMBAH DAN EDIT --}}
    <flux:modal
        name="book-form"
        class="md:w-[42rem] max-h-[90vh] overflow-y-auto"
    >
        <form wire:submit="save" class="space-y-5">

            <div>
                <flux:heading size="lg">
                    {{ $bookId ? __('books.edit') : __('books.add') }}
                </flux:heading>

                <flux:text size="sm" class="mt-1">
                    {{ $bookId
                        ? 'Ubah informasi buku.'
                        : 'Isi informasi buku dan inventaris awal.' }}
                </flux:text>
            </div>

            {{-- INFORMASI BUKU --}}
            <div class="space-y-4">
                <flux:input
                    wire:model="title"
                    :label="__('books.book_title')"
                />

                <flux:input
                    wire:model="author"
                    :label="__('books.author')"
                />

                <flux:input
                    wire:model="publisher"
                    :label="__('books.publisher')"
                />

                <flux:select
                    wire:model="category_id"
                    :label="__('books.category')"
                    :placeholder="__('books.select_category')"
                >
                    @foreach ($this->categories as $category)
                        <flux:select.option value="{{ $category->id }}">
                            {{ $category->name }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="published_year"
                    type="number"
                    :label="__('books.year')"
                />
            </div>


            {{-- INVENTARIS AWAL --}}
            @if (!$bookId)
                <div class="space-y-4 rounded-xl bg-zinc-900 p-4">

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <flux:heading size="sm">
                                {{ __('inventory.initial_inventory') }}
                            </flux:heading>

                            <flux:text size="xs" class="mt-1">
                                {{ __('inventory.initial_inventory_description') }}
                            </flux:text>
                        </div>
                    </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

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
                                :label="__('inventory.purchased_at')"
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

                            <div class="sm:col-span-2">
                                <flux:input
                                    wire:model="initialLocation"
                                    :label="__('inventory.location')"
                                    :placeholder="__('inventory.location_placeholder')"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <flux:textarea
                                    wire:model="notes"
                                    :label="__('inventory.purchase_notes')"
                                    rows="2"
                                />
                            </div>

                        </div>
                </div>
            @endif


            {{-- TOMBOL --}}
            <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:modal.close>
                    <flux:button variant="ghost">
                        {{ __('books.cancel') }}
                    </flux:button>
                </flux:modal.close>

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">
                        {{ __('books.save') }}
                    </span>

                    <span wire:loading wire:target="save">
                        Menyimpan...
                    </span>
                </flux:button>
            </div>

        </form>
    </flux:modal>

    {{-- MODAL KONFIRMASI HAPUS --}}
    <flux:modal name="confirm-delete-book" class="min-w-[22rem]">
        <div class="space-y-6">

            <flux:heading size="lg">
                {{ __('books.delete_title') }}
            </flux:heading>

            <flux:text>
                {{ __('books.delete_confirmation') }}
            </flux:text>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">
                        {{ __('books.cancel') }}
                    </flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="delete">
                    {{ __('books.delete') }}
                </flux:button>
            </div>

        </div>
    </flux:modal>
</div>

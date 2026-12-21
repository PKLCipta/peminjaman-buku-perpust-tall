
<?php

use App\Models\Book;
use App\Models\Category;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

    private const FIELDS = [
        'bookId',
        'title',
        'author',
        'publisher',
        'category_id',
        'published_year',
    ];

    // Reset pagination ketika pencarian berubah
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Reset pagination ketika kategori berubah
    public function updatedFilterCategory(): void
    {
        $this->resetPage();
    }

    // Mengambil data buku dan jumlah eksemplar dari book_items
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

    // Mengambil data kategori
    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get();
    }

    // Membuka modal tambah buku
    public function create(): void
    {
        $this->reset(self::FIELDS);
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

    // Menyimpan data buku
    public function save(): void
    {
        $validated = $this->validate([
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
        ]);

        try {
            DB::transaction(function () use ($validated) {
                if ($this->bookId) {
                    $book = Book::lockForUpdate()
                        ->findOrFail($this->bookId);

                    $book->update($validated);

                    $logMessage = "Mengubah data buku {$book->title}";
                } else {
                    $book = Book::create($validated);

                    $logMessage = "Menambahkan buku {$book->title}";
                }

                $book->load('category');

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($book)
                    ->withProperties([
                        'nama_buku' => $book->title,
                        'penulis' => $book->author,
                        'kategori' => $book->category->name,
                    ])
                    ->log($logMessage);
            });

            $this->reset(self::FIELDS);
            $this->resetValidation();

            unset($this->books);

            Flux::modal('book-form')->close();

            Flux::toast(__('books.saved'));

        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan data buku: '.$e->getMessage());

            Flux::toast(
                text: __('books.save_error'),
                variant: 'danger'
            );
        }
    }

    // Membuka konfirmasi hapus
    public function confirmDelete(int $id): void
    {
        $this->bookId = $id;

        Flux::modal('confirm-delete-book')->show();
    }

    // Menghapus data buku
    public function delete(): void
    {
        try {
            $result = DB::transaction(function () {
                $book = Book::with('category')
                    ->lockForUpdate()
                    ->findOrFail($this->bookId);

                // Buku tidak boleh dihapus jika masih memiliki inventaris
                if ($book->bookItems()->exists()) {
                    return 'has_items';
                }

                // Buku tidak boleh dihapus jika memiliki riwayat peminjaman
                if ($book->loans()->exists()) {
                    return 'has_loans';
                }

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($book)
                    ->withProperties([
                        'nama_buku' => $book->title,
                        'penulis' => $book->author,
                        'kategori' => $book->category?->name,
                    ])
                    ->log("Menghapus buku {$book->title}");

                $book->delete();

                return 'success';
            });

            $this->reset('bookId');

            Flux::modal('confirm-delete-book')->close();

            if ($result === 'has_items') {
                Flux::toast(
                    text: __('books.cannot_delete_items'),
                    variant: 'danger'
                );

                return;
            }

            if ($result === 'has_loans') {
                Flux::toast(
                    text: __('books.cannot_delete_loans'),
                    variant: 'danger'
                );

                return;
            }

            unset($this->books);

            Flux::toast(__('books.deleted'));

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
    {{-- Header --}}
    <div class="mb-6 flex items-center justify-between">
        <flux:heading size="xl">
            {{ __('books.title') }}
        </flux:heading>

        <flux:button variant="primary" icon="plus" wire:click="create">
            {{ __('books.add') }}
        </flux:button>
    </div>

    {{-- Search dan Filter --}}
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

    {{-- Tabel Buku --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left font-medium">
                        {{ __('books.table_title') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium">
                        {{ __('books.table_author') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium">
                        {{ __('books.table_publisher') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium">
                        {{ __('books.table_category') }}
                    </th>

                    <th class="px-4 py-3 text-left font-medium">
                        {{ __('books.table_year') }}
                    </th>

                    <th class="px-4 py-3 text-center font-medium">
                        {{ __('books.table_status') }}
                    </th>

                    <th class="px-4 py-3 text-center font-medium">
                        {{ __('books.total_copies') }}
                    </th>

                    <th class="px-4 py-3 text-center font-medium">
                        {{ __('books.available_copies') }}
                    </th>

                    <th class="px-4 py-3 text-right font-medium">
                        {{ __('books.actions') }}
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->books as $book)
                    <tr wire:key="book-{{ $book->id }}">

                        <td class="px-4 py-3 font-medium">
                            {{ $book->title }}
                        </td>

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

                        <td class="px-4 py-3">
                            {{ $book->published_year }}
                        </td>

                        {{-- Status berdasarkan inventaris --}}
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

                        {{-- Total eksemplar --}}
                        <td class="px-4 py-3 text-center">
                            {{ $book->total_eksemplar }}
                        </td>

                        {{-- Eksemplar tersedia --}}
                        <td class="px-4 py-3 text-center">
                            {{ $book->eksemplar_tersedia }}
                        </td>

                        {{-- Aksi --}}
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

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $this->books->links() }}
    </div>

    {{-- Modal Tambah dan Edit Buku --}}
    <flux:modal name="book-form" class="md:w-96">
        <form wire:submit="save" class="space-y-6">

            <flux:heading size="lg">
                {{ $bookId ? __('books.edit') : __('books.add') }}
            </flux:heading>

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

            {{-- Tombol Simpan --}}
            <div class="flex">
                <flux:spacer />

                <flux:button type="submit" variant="primary">
                    {{ __('books.save') }}
                </flux:button>
            </div>

        </form>
    </flux:modal>

    {{-- Modal Konfirmasi Hapus --}}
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

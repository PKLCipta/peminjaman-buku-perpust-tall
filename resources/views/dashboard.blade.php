
@php
    use App\Models\User;
    use App\Models\Book;
    use App\Models\Loan;
    use App\Models\Category;

    $totalUser = User::count();
    $totalBook = Book::count();
    $totalLoan = Loan::where('status', 'dipinjam')->count();
    $totalCategory = Category::count();
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="flex flex-col gap-6">

        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">
                    {{ __('general.welcome') }}
                </flux:heading>

                <flux:text class="mt-1 text-zinc-500">
                    Selamat datang di dashboard aplikasi perpustakaan.
                </flux:text>
            </div>

            <flux:button
                x-data
                x-on:click="$flux.dark = ! $flux.dark"
                icon="moon"
                variant="subtle"
                aria-label="Toggle dark mode"
            >
                Mode Tampilan
            </flux:button>
        </div>

        {{-- Welcome Card --}}
        <div class="relative overflow-hidden rounded-2xl border border-pink-200/60 bg-gradient-to-r from-pink-50 via-white to-rose-50 p-6 dark:border-pink-900/40 dark:from-zinc-900 dark:via-zinc-900 dark:to-pink-950/30">
            <div class="relative z-10 max-w-xl">
                <flux:badge color="pink" variant="pill">
                    Dashboard Perpustakaan
                </flux:badge>

                <flux:heading size="xl" class="mt-4">
                    Selamat Datang!
                </flux:heading>

                <flux:text class="mt-2 text-zinc-600 dark:text-zinc-400">
                    Kelola data perpustakaan dengan lebih mudah.
                    Pantau informasi pengguna, koleksi buku, dan
                    aktivitas peminjaman melalui dashboard ini.
                </flux:text>
            </div>

            <div class="pointer-events-none absolute -right-8 -top-12 h-56 w-56 rounded-full bg-pink-200/40 blur-3xl dark:bg-pink-500/10"></div>
            <div class="pointer-events-none absolute -bottom-20 right-32 h-40 w-40 rounded-full bg-rose-200/40 blur-3xl dark:bg-rose-500/10"></div>
        </div>

        {{-- Statistics --}}
        <div>
            <div class="mb-4">
                <flux:heading size="lg">
                    Ringkasan Data
                </flux:heading>

                <flux:text class="mt-1 text-sm text-zinc-500">
                    Informasi terkini mengenai perpustakaan.
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                {{-- Total User --}}
                <flux:card class="relative overflow-hidden">
                    <div class="flex items-start justify-between">
                        <div>
                            <flux:text class="font-medium text-zinc-500">
                                Total User
                            </flux:text>

                            <flux:heading size="xl" class="mt-3">
                                {{ number_format($totalUser) }}
                            </flux:heading>

                            <flux:text class="mt-1 text-xs text-zinc-500">
                                Pengguna terdaftar
                            </flux:text>
                        </div>

                        <div class="rounded-xl bg-blue-100 p-3 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                            <flux:icon.users size="xl" />
                        </div>
                    </div>
                </flux:card>

                {{-- Total Buku --}}
                <flux:card class="relative overflow-hidden">
                    <div class="flex items-start justify-between">
                        <div>
                            <flux:text class="font-medium text-zinc-500">
                                Total Buku
                            </flux:text>

                            <flux:heading size="xl" class="mt-3">
                                {{ number_format($totalBook) }}
                            </flux:heading>

                            <flux:text class="mt-1 text-xs text-zinc-500">
                                Koleksi buku
                            </flux:text>
                        </div>

                        <div class="rounded-xl bg-pink-100 p-3 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400">
                            <flux:icon.book-open size="xl" />
                        </div>
                    </div>
                </flux:card>

                {{-- Peminjaman Aktif --}}
                <flux:card class="relative overflow-hidden">
                    <div class="flex items-start justify-between">
                        <div>
                            <flux:text class="font-medium text-zinc-500">
                                Peminjaman Aktif
                            </flux:text>

                            <flux:heading size="xl" class="mt-3">
                                {{ number_format($totalLoan) }}
                            </flux:heading>

                            <flux:text class="mt-1 text-xs text-zinc-500">
                                Buku sedang dipinjam
                            </flux:text>
                        </div>

                        <div class="rounded-xl bg-amber-100 p-3 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <flux:icon.bookmark size="xl" />
                        </div>
                    </div>
                </flux:card>

                {{-- Total Kategori --}}
                <flux:card class="relative overflow-hidden">
                    <div class="flex items-start justify-between">
                        <div>
                            <flux:text class="font-medium text-zinc-500">
                                Total Kategori
                            </flux:text>

                            <flux:heading size="xl" class="mt-3">
                                {{ number_format($totalCategory) }}
                            </flux:heading>

                            <flux:text class="mt-1 text-xs text-zinc-500">
                                Kategori buku
                            </flux:text>
                        </div>

                        <div class="rounded-xl bg-emerald-100 p-3 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <flux:icon.tag size="xl" />
                        </div>
                    </div>
                </flux:card>

            </div>
        </div>

        {{-- Information --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

            <flux:card class="lg:col-span-2">
                <flux:heading size="lg">
                    Informasi Perpustakaan
                </flux:heading>

                <flux:text class="mt-2 text-sm text-zinc-500">
                    Sistem informasi perpustakaan digunakan untuk
                    mengelola koleksi buku, data pengguna, serta
                    transaksi peminjaman dan pengembalian buku.
                </flux:text>
            </flux:card>

            <flux:card>
                <div class="flex items-center gap-3">
                    <div class="rounded-xl bg-pink-100 p-3 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400">
                        <flux:icon.shield-check size="xl" />
                    </div>

                    <div>
                        <flux:heading size="sm">
                            Sistem Aktif
                        </flux:heading>

                        <flux:text class="mt-1 text-xs text-zinc-500">
                            Aplikasi perpustakaan
                        </flux:text>
                    </div>
                </div>
            </flux:card>

        </div>

    </div>
</x-layouts::app>
    
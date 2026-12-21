<?php

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    private function validLoans(Builder $query): void
    {
        $query->whereIn('status', ['dipinjam', 'dikembalikan']);
    }

    #[Computed]
    public function totalAnggota(): int
    {
        return User::where('role', 'member')->count();
    }

    #[Computed]
    public function anggotaAktif(): int
    {
        return User::where('role', 'member')
            ->whereHas('loans', function ($query) {
                $this->validLoans($query);
                $query->whereDate(
                    'tanggal_pinjam',
                    '>=',
                    now()->subDays(30)->toDateString()
                );
            })
            ->count();
    }

    #[Computed]
    public function totalPeminjaman(): int
    {
        return Loan::whereIn('status', [
            'dipinjam',
            'dikembalikan',
        ])->count();
    }

    #[Computed]
    public function peminjamanBulanIni(): int
    {
        return Loan::whereIn('status', [
            'dipinjam',
            'dikembalikan',
        ])
            ->whereMonth('tanggal_pinjam', now()->month)
            ->whereYear('tanggal_pinjam', now()->year)
            ->count();
    }

    #[Computed]
    public function trenPeminjaman()
    {
        $start = now()->startOfMonth()->subMonths(11);

        return collect(range(0, 11))->map(function ($index) use ($start) {
            $month = $start->copy()->addMonths($index);

            $total = Loan::whereIn('status', [
                'dipinjam',
                'dikembalikan',
            ])
                ->whereBetween('tanggal_pinjam', [
                    $month->copy()->startOfMonth()->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ])
                ->count();

            return [
                'label' => $month->translatedFormat('M Y'),
                'total' => $total,
            ];
        });
    }

    #[Computed]
    public function anggotaTeraktif()
    {
        return User::where('role', 'member')
            ->withCount([
                'loans as total_peminjaman' => function ($query) {
                    $this->validLoans($query);
                },
            ])
            ->withMax([
                'loans as peminjaman_terakhir' => function ($query) {
                    $this->validLoans($query);
                },
            ], 'tanggal_pinjam')
            ->orderByDesc('total_peminjaman')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function bukuTerpopuler()
    {
        return Book::withCount([
            'loans as total_peminjaman' => function ($query) {
                $this->validLoans($query);
            },
        ])
            ->orderByDesc('total_peminjaman')
            ->limit(5)
            ->get()
            ->filter(fn ($book) => $book->total_peminjaman > 0);
    }
};
?>

<div class="flex flex-col gap-6">

    {{-- Header --}}
    <div>
        <flux:heading size="xl">
            {{ __('analytics.title') }}
        </flux:heading>
        <flux:text class="mt-1 text-zinc-500">
            {{ __('analytics.description') }}
        </flux:text>
    </div>

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <flux:card>
            <flux:text class="text-zinc-500">
                {{ __('analytics.total_members') }}
            </flux:text>
            <flux:heading size="xl" class="mt-3">
                {{ number_format($this->totalAnggota) }}
            </flux:heading>
            <flux:text class="mt-1 text-xs text-zinc-500">
                {{ __('analytics.registered_members') }}
            </flux:text>
        </flux:card>

        <flux:card>
            <flux:text class="text-zinc-500">
                {{ __('analytics.active_members') }}
            </flux:text>
            <flux:heading size="xl" class="mt-3">
                {{ number_format($this->anggotaAktif) }}
            </flux:heading>
            <flux:text class="mt-1 text-xs text-zinc-500">
                {{ __('analytics.active_last_30_days') }}
            </flux:text>
        </flux:card>

        <flux:card>
            <flux:text class="text-zinc-500">
                {{ __('analytics.total_loans') }}
            </flux:text>
            <flux:heading size="xl" class="mt-3">
                {{ number_format($this->totalPeminjaman) }}
            </flux:heading>
            <flux:text class="mt-1 text-xs text-zinc-500">
                {{ __('analytics.valid_transactions') }}
            </flux:text>
        </flux:card>

        <flux:card>
            <flux:text class="text-zinc-500">
                {{ __('analytics.loans_this_month') }}
            </flux:text>
            <flux:heading size="xl" class="mt-3">
                {{ number_format($this->peminjamanBulanIni) }}
            </flux:heading>
            <flux:text class="mt-1 text-xs text-zinc-500">
                {{ __('analytics.monthly_transactions') }}
            </flux:text>
        </flux:card>

    </div>

    {{-- Chart --}}
    <flux:card>
        <div class="mb-5">
            <flux:heading size="lg">
                {{ __('analytics.loan_trends') }}
            </flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-500">
                {{ __('analytics.loan_trends_description') }}
            </flux:text>
        </div>

        <div
            wire:ignore
            x-data="{
                init() {
                    if (!window.Chart) {
                        console.error('Chart.js belum dimuat.');
                        return;
                    }

                    new window.Chart(this.$refs.chart, {
                        type: 'line',
                        data: {
                            labels: @js($this->trenPeminjaman->pluck('label')),
                            datasets: [{
                                label: @js(__('analytics.loans')),
                                data: @js($this->trenPeminjaman->pluck('total')),
                                borderColor: '#ec4899',
                                backgroundColor: 'rgba(236, 72, 153, 0.10)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 3,
                                pointBackgroundColor: '#ec4899'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    });
                }
            }"
            class="relative h-80 w-full"
        >
            <canvas x-ref="chart"></canvas>
        </div>
    </flux:card>

    {{-- Tables --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        {{-- Active Members --}}
        <flux:card>
            <div class="mb-4">
                <flux:heading size="lg">
                    {{ __('analytics.most_active_members') }}
                </flux:heading>
                <flux:text class="mt-1 text-sm text-zinc-500">
                    {{ __('analytics.most_active_members_description') }}
                </flux:text>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead>
                        <tr class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700">
                            <th class="py-3 text-start">
                                {{ __('analytics.member') }}
                            </th>
                            <th class="py-3 text-center">
                                {{ __('analytics.loan_count') }}
                            </th>
                            <th class="py-3 text-end">
                                {{ __('analytics.last_loan') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($this->anggotaTeraktif as $anggota)
                            <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                <td class="py-3 font-medium">
                                    {{ $anggota->name }}
                                </td>
                                <td class="py-3 text-center">
                                    {{ $anggota->total_peminjaman }}
                                </td>
                                <td class="py-3 text-end text-zinc-500">
                                    {{ $anggota->peminjaman_terakhir
                                        ? Carbon::parse($anggota->peminjaman_terakhir)->format('d/m/Y')
                                        : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-zinc-500">
                                    {{ __('analytics.no_members') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>

        {{-- Popular Books --}}
        <flux:card>
            <div class="mb-4">
                <flux:heading size="lg">
                    {{ __('analytics.most_popular_books') }}
                </flux:heading>
                <flux:text class="mt-1 text-sm text-zinc-500">
                    {{ __('analytics.most_popular_books_description') }}
                </flux:text>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead>
                        <tr class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700">
                            <th class="py-3 text-start">
                                {{ __('analytics.book_title') }}
                            </th>
                            <th class="py-3 text-start">
                                {{ __('analytics.author') }}
                            </th>
                            <th class="py-3 text-end">
                                {{ __('analytics.borrowed') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($this->bukuTerpopuler as $buku)
                            <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                <td class="py-3 font-medium">
                                    {{ $buku->title }}
                                </td>
                                <td class="py-3 text-zinc-500">
                                    {{ $buku->author }}
                                </td>
                                <td class="py-3 text-end">
                                    {{ $buku->total_peminjaman }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-zinc-500">
                                    {{ __('analytics.no_books') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>

    </div>

</div>

@php
    // Simpan pilihan saat URL berisi ?layout=navbar atau ?layout=sidebar
    if (in_array(request('layout'), ['sidebar', 'navbar'])) {
        session(['layout' => request('layout')]);
    }
@endphp

<x-layouts::app.sidebar :title="$title ?? null" :layout="session('layout', 'sidebar')">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>

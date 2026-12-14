<x-app-layout>
    <x-slot name="title">Katalog barang</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow mb-2">KemahIn / Katalog</p><h1 class="font-display text-3xl sm:text-4xl">Bekal buat ke alam.</h1><p class="muted mt-3">Cari yang pas, cek stok, lalu rencanakan perjalananmu.</p></div>
            <p class="muted text-sm">{{ $items->total() }} barang di rak</p>
        </div>
    </x-slot>
    <div class="page-shell py-7 sm:py-10">
        <form method="GET" action="{{ route('catalog.index') }}" class="surface mb-8 grid items-end gap-4 p-4 sm:grid-cols-[1fr_1fr_auto] sm:p-5" role="search">
            <x-field name="q" label="Cari barang" type="search" :value="request('q')" placeholder="Nama barang atau merek" id="catalog-search" />
            <x-field name="category" label="Kategori" type="select" :value="request('category')" :options="$categories->pluck('name', 'slug')->all()" id="catalog-category" />
            <button type="submit" class="btn-primary">Tampilkan barang</button>
        </form>
        @if (request()->filled('q') || request()->filled('category'))
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 text-sm"><p class="muted">{{ $items->total() }} hasil{{ request('q') ? ' untuk “'.request('q').'”' : ' dalam kategori ini' }}</p><a href="{{ route('catalog.index') }}" class="text-link">Reset pencarian</a></div>
        @endif
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($items as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="surface col-span-full py-12 px-6 text-center">
                    <x-icon name="bag" class="muted mx-auto size-12" />
                    <h2 class="mt-5 font-display text-2xl">Barangnya belum ketemu, nih.</h2>
                    <p class="muted mx-auto mt-3 max-w-md">Coba kata yang lebih singkat atau ganti kategori. Siapa tahu bekal perjalananmu ada di rak sebelah.</p>
                    <a href="{{ route('catalog.index') }}" class="btn-secondary mt-6">Lihat semua barang</a>
                </div>
            @endforelse
        </div>
        <div class="mt-8">{{ $items->onEachSide(1)->links() }}</div>
        <p class="muted mt-6 text-xs leading-relaxed">Sisa stok menunjukkan ketersediaan hari ini. Stok untuk tanggal perjalananmu akan diperiksa saat membuat penyewaan. Harga dihitung per hari, termasuk hari ambil dan kembali.</p>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="title">{{ $item->name }}</x-slot>
    <div class="page-shell py-7 sm:py-10">
        <nav aria-label="Jejak halaman" class="muted mb-6 flex flex-wrap items-center gap-2 text-sm"><a href="{{ route('catalog.index') }}" class="text-link">Katalog</a><span aria-hidden="true">/</span><a href="{{ route('catalog.index', ['category' => $item->category->slug]) }}" class="text-link">{{ $item->category->name }}</a></nav>
        <div class="grid gap-8 lg:grid-cols-2 lg:gap-14">
            <figure>
                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" width="900" height="750" fetchpriority="high" class="aspect-[6/5] w-full rounded-md border border-[var(--line)] object-cover">
                @if (! str_contains($item->image_url, '/storage/')) <figcaption class="muted mt-3 text-xs">Foto ilustrasi perlengkapan outdoor. Foto barang akan tampil setelah diunggah staf gudang.</figcaption> @endif
            </figure>
            <section>
                <p class="eyebrow">{{ $item->category->name }} / {{ $item->brand }}</p>
                <h1 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">{{ $item->name }}</h1>
                <p class="mt-5"><span class="text-3xl font-bold">Rp{{ number_format($item->daily_price, 0, ',', '.') }}</span><span class="muted text-sm"> / hari</span></p>
                <div class="mt-5 flex flex-wrap items-center gap-3"><x-status-badge :status="$item->available_stock > 0 ? 'available' : 'unavailable'" /><span class="muted text-sm">Sisa {{ $item->available_stock }} unit hari ini</span></div>
                <p class="muted mt-6 whitespace-pre-line leading-relaxed">{{ $item->description }}</p>
                <dl class="mt-6 grid grid-cols-2 gap-4 border-y border-[var(--line)] py-5 text-sm"><div><dt class="muted">Kondisi barang</dt><dd class="mt-1 font-semibold">{{ $item->condition }}</dd></div><div><dt class="muted">Merek</dt><dd class="mt-1 font-semibold">{{ $item->brand }}</dd></div></dl>
                <p class="muted mt-5 text-sm leading-relaxed">Pilih tanggal dan jumlah di halaman penyewaan. Stok akan dicek lagi sesuai jadwal perjalananmu.</p>
                @auth
                    @if (auth()->user()->hasRole('penyewa'))
                        <a href="{{ route('rentals.index', ['item' => $item->id]) }}" class="btn-primary mt-6 w-full sm:w-auto">Sewa barang ini</a>
                    @else
                        <a href="{{ route('rentals.index') }}" class="btn-primary mt-6">Lihat penyewaan</a>
                    @endif
                @else
                    <div class="mt-6 flex flex-wrap gap-3"><a href="{{ route('login') }}" class="btn-primary">Masuk untuk sewa</a><a href="{{ route('register') }}" class="btn-secondary">Daftar akun</a></div>
                @endauth
            </section>
        </div>
    </div>
</x-app-layout>

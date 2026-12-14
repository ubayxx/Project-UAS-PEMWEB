<x-app-layout>
    <x-slot name="title">Beranda akun</x-slot>
    <x-slot name="header">
        <p class="eyebrow mb-2">{{ ['superadmin' => 'Superadmin', 'staf_gudang' => 'Staf gudang', 'kasir' => 'Kasir', 'penyewa' => 'Penyewa'][$role] ?? ucfirst($role) }}</p>
        <h1 class="font-display text-3xl sm:text-4xl">Halo, {{ auth()->user()->name }}.</h1>
        <p class="muted mt-3">{{ $role === 'penyewa' ? 'Rencana perjalanan dan perlengkapanmu, mulai dari sini.' : 'Mari cek perlengkapan dan perjalanan yang perlu diurus hari ini.' }}</p>
    </x-slot>
    <div class="page-shell py-8 sm:py-10">
        <section class="surface mb-8 flex flex-col justify-between gap-5 p-5 sm:flex-row sm:items-center sm:p-7">
            <div><h2 class="font-display text-2xl">{{ $role === 'penyewa' ? 'Sudah ada tujuan berikutnya?' : 'Mulai dari yang perlu diurus.' }}</h2><p class="muted mt-2 text-sm">{{ $role === 'penyewa' ? 'Lihat katalog, tentukan tanggal, dan susun bekal perjalanan.' : 'Buka daftar untuk melihat detail dan memperbarui data.' }}</p></div>
            <div class="flex shrink-0 flex-wrap gap-3">
                @if ($role === 'superadmin')
                    <a href="{{ route('users.index') }}" class="btn-primary">Kelola pengguna</a><a href="{{ route('categories.index') }}" class="btn-secondary">Kategori</a>
                @elseif ($role === 'staf_gudang')
                    <a href="{{ route('items.index') }}" class="btn-primary">Kelola barang</a><a href="{{ route('rentals.index') }}" class="btn-secondary">Penyewaan</a>
                @elseif ($role === 'kasir')
                    <a href="{{ route('payments.index') }}" class="btn-primary">Periksa pembayaran</a>
                @else
                    <a href="{{ route('catalog.index') }}" class="btn-primary">Cari perlengkapan</a><a href="{{ route('rentals.index') }}" class="btn-secondary">Penyewaan saya</a>
                @endif
            </div>
        </section>
        @if (! empty($stats))
            <dl class="mb-10 grid grid-cols-2 gap-6 border-y border-[var(--line)] py-6 md:grid-cols-4">
                @foreach ($stats as $label => $value)
                    <div><dt class="muted text-sm">{{ $label }}</dt><dd class="mt-2 font-display text-3xl">{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><h2 class="font-display text-2xl">Penyewaan terbaru</h2><a href="{{ route('rentals.index') }}" class="text-link text-sm">Lihat daftar penyewaan</a></div>
        <x-table :columns="['Kode sewa', 'Penyewa', 'Jadwal', 'Total', 'Status']" caption="Penyewaan terbaru">
            @forelse ($recentRentals as $rental)
                <tr><th scope="row" class="px-4 py-5 font-semibold sm:px-6">{{ $rental->code }}</th><td class="px-4 py-5 sm:px-6">{{ $rental->user->name }}</td><td class="px-4 py-5 text-xs sm:px-6">{{ $rental->start_date->format('d M Y') }} – {{ $rental->end_date->format('d M Y') }}</td><td class="px-4 py-5 sm:px-6">Rp{{ number_format($rental->total_price, 0, ',', '.') }}</td><td class="px-4 py-5 sm:px-6"><x-status-badge :status="$rental->status" /></td></tr>
            @empty
                <tr><td colspan="5" class="px-6 py-10 text-center"><p class="font-display text-xl">Belum ada perjalanan tercatat.</p><p class="muted mt-2">Penyewaan baru akan muncul di sini.</p></td></tr>
            @endforelse
        </x-table>
    </div>
</x-app-layout>

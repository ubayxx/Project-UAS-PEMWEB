<x-app-layout>
    <x-slot name="title">Sewa gampang, kemah tenang.</x-slot>
    <section class="page-shell grid items-center gap-10 pb-12 pt-9 sm:pb-16 sm:pt-12 lg:grid-cols-[1.05fr_1fr] lg:gap-12 lg:py-16">
        <div>
            <p class="eyebrow mb-5 flex items-center gap-2"><span class="h-px w-8 bg-earth dark:bg-paper"></span> Persewaan perlengkapan outdoor</p>
            <h1 class="hero-title max-w-xl">Sewa gampang,<br>kemah <span class="text-forest dark:text-[#A3B49A]">tenang.</span></h1>
            <p class="muted mt-6 max-w-lg text-base leading-relaxed sm:text-lg">Rencana ke alam nggak perlu nunggu punya semua alat. Pilih perlengkapanmu, tentukan tanggal, lalu ajak teman berangkat.</p>
            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="{{ route('catalog.index') }}" class="btn-primary px-6">Cari perlengkapan <x-icon name="arrow" class="size-4" /></a>
                <a href="#cara-sewa" class="text-link text-sm">Gimana cara sewanya?</a>
            </div>
            <p class="muted mt-8 flex items-center gap-2 text-xs sm:text-sm"><x-icon name="tent" class="size-5" /> Dari tenda sampai teman masak di gunung.</p>
        </div>
        <figure class="relative mb-4 ml-3 mr-0 sm:ml-8 lg:ml-0">
            <div class="absolute -bottom-4 -left-3 -z-10 h-4/5 w-full rounded-md border border-earth/30 dark:border-paper/30 sm:-left-5"></div>
            <img src="{{ asset('images/camp-hero.jpg') }}" alt="Pemandangan hutan dari pintu tenda berwarna jingga" width="1400" height="934" fetchpriority="high" class="aspect-[5/4] w-full rounded-md object-cover sm:aspect-[6/5] lg:aspect-[4/5] lg:max-h-[520px]">
            <div class="camp-patch absolute -left-3 bottom-7 sm:-left-8" aria-hidden="true"><x-icon name="tent" class="size-8" /><span class="text-center text-xs font-semibold leading-tight">Ayo<br>ke luar.</span></div>
            <figcaption class="muted mt-4 text-right text-sm">Bekal cerita dari alam.</figcaption>
        </figure>
    </section>

    <section class="border-y border-[var(--line)] bg-[var(--surface)] py-8 sm:py-10" aria-labelledby="kategori-heading">
        <div class="page-shell">
            <div class="mb-6 flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="kategori-heading" class="font-display text-2xl sm:text-3xl">Mau bawa apa?</h2>
                <span class="muted text-sm">Pilih dari kategori perlengkapan</span>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @forelse ($categories as $category)
                    <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" class="category-link">
                        <x-icon :name="$category->icon" class="size-7 shrink-0 text-forest dark:text-[#A3B49A]" />
                        <div><h3 class="text-sm font-semibold leading-relaxed">{{ $category->name }}</h3><p class="muted mt-1 text-xs sm:text-sm">{{ $category->items_count }} pilihan barang</p></div>
                    </a>
                @empty
                    <p class="muted col-span-full py-3">Rak kategorinya sedang disiapkan. Cek lagi sebentar, ya.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="page-shell py-12 sm:py-16" aria-labelledby="populer-heading">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow mb-2">Bekal yang sering diajak jalan</p><h2 id="populer-heading" class="section-title">Barang populer</h2></div>
            <a href="{{ route('catalog.index') }}" class="text-link text-sm">Lihat semua barang <x-icon name="arrow" class="size-4" /></a>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($popularItems as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="surface col-span-full p-8"><h3 class="font-display text-2xl">Perlengkapannya lagi ditata.</h3><p class="muted mt-3">Belum ada barang di rak. Mampir lagi nanti untuk cek perlengkapannya.</p></div>
            @endforelse
        </div>
    </section>

    <section id="cara-sewa" class="topographic border-y border-[var(--line)] py-12 sm:py-16 lg:py-20" aria-labelledby="langkah-heading">
        <div class="page-shell grid gap-9 lg:grid-cols-[.9fr_1.2fr] lg:gap-20">
            <div><p class="eyebrow mb-4">Dari layar ke jalur pendakian</p><h2 id="langkah-heading" class="section-title max-w-lg">Empat langkah.<br>Habis itu, berangkat.</h2><p class="muted mt-5 max-w-[32ch] text-base leading-[1.85]">Urus bekalnya di sini. Simpan tenaga buat perjalanan nanti.</p></div>
            <ol class="grid gap-7 sm:gap-8">
                @foreach ([['Pilih perlengkapan', 'Cari barang sesuai rencana perjalanan dan cek stok yang tersedia.'], ['Tentukan tanggal', 'Masuk ke akun, pilih jumlah barang, lalu atur hari ambil dan hari kembali.'], ['Selesaikan pembayaran', 'Kirim bukti pembayaran dari akunmu, lalu tunggu verifikasi kasir.'], ['Ambil, pakai, kembalikan', 'Ambil barang setelah pesanan disetujui. Pulang tepat waktu, bawa ceritanya.']] as $step)
                    <li class="grid grid-cols-[2rem_minmax(0,1fr)] gap-3 sm:grid-cols-[2.5rem_minmax(0,1fr)] sm:gap-5"><span aria-hidden="true" class="pt-0.5 font-display text-xl font-medium text-earth dark:text-[#A3B49A]">0{{ $loop->iteration }}</span><div><h3 class="text-base font-semibold leading-relaxed sm:text-lg">{{ $step[0] }}</h3><p class="muted mt-1.5 max-w-[48ch] text-sm leading-[1.85] sm:text-base">{{ $step[1] }}</p></div></li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="page-shell py-12 sm:py-16">
        <div class="flex flex-col justify-between gap-6 border-y-2 border-forest py-8 dark:border-[#A3B49A] sm:flex-row sm:items-center">
            <div><p class="eyebrow mb-2">Akhir pekan mau ke mana?</p><h2 class="font-display text-3xl sm:text-4xl">Ranselnya boleh kosong dulu.</h2><p class="muted mt-3">Daftar akun, pilih perlengkapan, dan mulai rencanakan perjalananmu.</p></div>
            @guest
                <a href="{{ route('register') }}" class="btn-primary shrink-0 self-start border-fire bg-fire text-ink hover:bg-[#E37842] dark:border-fire dark:bg-fire dark:text-ink dark:hover:bg-[#E37842] sm:self-center">Daftar & siapkan perjalanan</a>
            @else
                <a href="{{ route('rentals.index') }}" class="btn-primary shrink-0 self-start sm:self-center">Atur penyewaanmu</a>
            @endguest
        </div>
    </section>
</x-app-layout>

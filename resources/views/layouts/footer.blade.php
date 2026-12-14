<footer class="mt-auto border-t border-[var(--line)] bg-[var(--surface)]">
    <div class="page-shell flex flex-col gap-6 py-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 font-display text-xl font-semibold"><x-application-logo class="size-7" /> KemahIn</a>
            <p class="muted mt-1 text-sm">Bawa cerita pulang. Perlengkapan bisa sewa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
            <a href="{{ route('catalog.index') }}" class="text-link">Katalog barang</a>
            <a href="{{ route('home') }}#cara-sewa" class="text-link">Cara sewa</a>
            <span class="muted w-full text-xs sm:w-auto">© {{ date('Y') }} KemahIn</span>
        </div>
    </div>
</footer>

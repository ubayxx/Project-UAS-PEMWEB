@php
    $navigationLinks = [['route' => 'catalog.index', 'label' => 'Katalog barang', 'active' => 'catalog.*']];
    if (auth()->check()) {
        $navigationLinks[] = ['route' => 'dashboard', 'label' => 'Beranda akun', 'active' => 'dashboard*'];
        if (auth()->user()->hasRole('superadmin')) {
            $navigationLinks[] = ['route' => 'users.index', 'label' => 'Pengguna', 'active' => 'users.*'];
            $navigationLinks[] = ['route' => 'categories.index', 'label' => 'Kategori', 'active' => 'categories.*'];
        }
        if (auth()->user()->hasRole('staf_gudang')) {
            $navigationLinks[] = ['route' => 'items.index', 'label' => 'Kelola barang', 'active' => 'items.*'];
        }
        $navigationLinks[] = ['route' => 'rentals.index', 'label' => 'Penyewaan', 'active' => 'rentals.*'];
        if (auth()->user()->hasAnyRole(['superadmin', 'kasir', 'penyewa'])) {
            $navigationLinks[] = ['route' => 'payments.index', 'label' => 'Pembayaran', 'active' => 'payments.*'];
        }
    }
@endphp
<header class="border-b border-[var(--line)] bg-[var(--surface)]" x-data="{ menuOpen: false }" @keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.menuButton.focus(); }">
    <div class="page-shell">
        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-3 py-4 sm:gap-x-6 lg:min-h-24 lg:grid-cols-[auto_minmax(14rem,1fr)_auto]">
            <a href="{{ route('home') }}" class="flex min-h-11 shrink-0 items-center gap-2 sm:gap-2.5" aria-label="KemahIn, halaman utama">
                <x-application-logo class="size-8 text-forest dark:text-[#A3B49A] sm:size-10" />
                <span class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">Kemah<span class="text-fire">In</span></span>
            </a>
            <form action="{{ route('catalog.index') }}" method="GET" role="search" class="order-3 col-span-2 flex min-w-0 w-full items-center lg:order-none lg:col-span-1 lg:mx-auto lg:max-w-md">
                <label for="global-search" class="sr-only">Cari perlengkapan camping</label>
                <div class="relative w-full">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-3.5 size-4 muted" />
                    <input id="global-search" name="q" type="search" value="{{ request('q') }}" placeholder="Cari tenda, carrier, kompor…" class="form-input pl-10 pr-14 text-sm">
                    <button type="submit" class="absolute inset-y-0 right-0 min-w-12 rounded-r-md text-sm font-semibold hover:bg-[var(--soft)]" aria-label="Cari barang">Cari</button>
                </div>
            </form>
            <div class="flex min-w-0 items-center justify-end gap-1 sm:gap-3">
                <button type="button" x-data @click="$store.theme.toggle()" :aria-pressed="$store.theme.dark" class="header-control size-11 shrink-0 justify-center p-2" aria-label="Ganti mode gelap">
                    <span class="dark:hidden"><x-icon name="moon" /></span>
                    <span class="hidden dark:inline"><x-icon name="sun" /></span>
                </button>
                @guest
                    <a href="{{ route('login') }}" class="header-control hidden sm:inline-flex">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">Daftar</a>
                @else
                    <a href="{{ route('profile.edit') }}" class="account-link hidden min-w-0 max-w-64 items-center gap-2 lg:inline-flex" aria-label="Profil {{ auth()->user()->name }}">
                        <x-icon name="user" class="size-5 shrink-0" /><span class="account-name min-w-0 wrap-anywhere text-sm leading-snug">{{ auth()->user()->name }}</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="hidden shrink-0 lg:block">@csrf <button type="submit" class="header-control">Keluar</button></form>
                @endguest
                <button type="button" x-ref="menuButton" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-controls="mobile-menu" class="header-control shrink-0 gap-2 px-2 lg:hidden"><x-icon name="menu" class="size-4" /> Menu</button>
            </div>
        </div>
        <nav aria-label="Navigasi utama" class="hidden flex-wrap items-center gap-x-1 border-t border-[var(--line)] lg:flex">
            @foreach ($navigationLinks as $link)
                <a href="{{ route($link['route']) }}" class="nav-link" @if (request()->routeIs($link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
            @guest <a href="{{ route('home') }}#cara-sewa" class="nav-link">Cara sewa</a> @endguest
        </nav>
    </div>
    <nav id="mobile-menu" aria-label="Navigasi ponsel" x-cloak x-show="menuOpen" class="border-t border-[var(--line)] lg:hidden">
        <div class="page-shell grid gap-1 py-3 sm:grid-cols-2">
            @foreach ($navigationLinks as $link)
                <a href="{{ route($link['route']) }}" class="nav-link" @if (request()->routeIs($link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
            @guest
                <a href="{{ route('home') }}#cara-sewa" class="nav-link">Cara sewa</a>
                <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                <a href="{{ route('register') }}" class="nav-link">Daftar akun</a>
            @else
                <p class="col-span-full pb-2 pt-1 text-sm font-semibold wrap-anywhere">{{ auth()->user()->name }}</p>
                <a href="{{ route('profile.edit') }}" class="nav-link">Profil saya</a>
                <form action="{{ route('logout') }}" method="POST">@csrf <button type="submit" class="nav-link w-full text-left">Keluar dari akun</button></form>
            @endguest
        </div>
    </nav>
</header>

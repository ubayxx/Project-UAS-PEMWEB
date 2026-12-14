<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.head', ['pageTitle' => isset($title) ? trim(strip_tags($title)) : 'Perlengkapan sewa & petualangan'])
</head>
<body class="flex min-h-dvh flex-col font-sans antialiased">
    <a href="#konten-utama" class="sr-only z-100 bg-forest p-3 text-white focus:not-sr-only focus:absolute">Langsung ke konten</a>
    @include('layouts.navigation')
    @isset($header)
        <header class="border-b border-[var(--line)] bg-[var(--surface)]">
            <div class="page-shell py-7 sm:py-9">{{ $header }}</div>
        </header>
    @endisset
    <main id="konten-utama" class="min-w-0 flex-1">
        <x-flash-message />
        {{ $slot }}
    </main>
    @include('layouts.footer')
    @stack('scripts')
</body>
</html>

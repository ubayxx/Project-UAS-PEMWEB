<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#2F4A3A">
<meta name="description" content="Sewa perlengkapan camping di KemahIn. Pilih barang, atur tanggal, dan siapkan perjalananmu. Sewa gampang, kemah tenang.">
<title>{{ $pageTitle }} | KemahIn</title>
<script>
    (() => {
        let theme;
        try { theme = localStorage.getItem('theme'); } catch {}
        document.documentElement.classList.toggle('dark', theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches));
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bitter:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])

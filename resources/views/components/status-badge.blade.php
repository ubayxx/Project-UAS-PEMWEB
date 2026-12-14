@props(['status'])
@php
    $labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rented' => 'Sedang disewa', 'returned' => 'Dikembalikan', 'cancelled' => 'Dibatalkan', 'rejected' => 'Ditolak', 'verified' => 'Terverifikasi', 'available' => 'Tersedia', 'unavailable' => 'Stok habis'];
    $tone = match ($status) {
        'approved', 'verified', 'available' => 'border-green-700/20 bg-green-100 text-green-900 dark:border-green-300/20 dark:bg-green-900/50 dark:text-green-200',
        'rented' => 'border-sky-700/20 bg-sky-100 text-sky-900 dark:border-sky-300/20 dark:bg-sky-900/50 dark:text-sky-200',
        'pending' => 'border-amber-700/20 bg-amber-100 text-amber-900 dark:border-amber-300/20 dark:bg-amber-900/50 dark:text-amber-200',
        'rejected', 'unavailable' => 'border-red-700/20 bg-red-100 text-red-900 dark:border-red-300/20 dark:bg-red-900/50 dark:text-red-200',
        default => 'border-[var(--line)] bg-[var(--soft)] text-[var(--foreground)]',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-sm border px-2 py-1 text-xs font-semibold '.$tone]) }}>{{ $labels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</span>

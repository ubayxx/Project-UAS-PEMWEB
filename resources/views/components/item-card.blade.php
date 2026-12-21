@props(['item'])
<article {{ $attributes->merge(['class' => 'surface group flex min-w-0 flex-col']) }}>
    <a href="{{ route('catalog.show', $item) }}" class="relative block overflow-hidden rounded-t-md" tabindex="-1" aria-hidden="true">
        <img src="{{ $item->image_url }}" alt="{{ $item->name }}" width="640" height="480" loading="lazy" class="aspect-[4/3] w-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.025]">
    </a>
    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <p class="muted text-xs">{{ $item->category->name }} · {{ $item->brand }}</p>
        <h3 class="mt-2 font-display text-xl leading-snug"><a href="{{ route('catalog.show', $item) }}" class="inline-flex min-h-11 items-center hover:underline">{{ $item->name }}</a></h3>
        <p class="mt-2 text-sm">
            @if ($item->reviews_count > 0)
                <span class="font-semibold text-earth dark:text-[#A3B49A]">★ {{ number_format((float) $item->reviews_avg_rating, 1) }}</span>
                <span class="muted">({{ $item->reviews_count }} ulasan)</span>
            @else
                <span class="muted">Belum ada ulasan</span>
            @endif
        </p>
        <div class="mt-auto flex flex-wrap items-end justify-between gap-3 border-t border-[var(--line)] pt-4">
            <p><span class="text-lg font-bold">Rp{{ number_format($item->daily_price, 0, ',', '.') }}</span><span class="muted text-xs"> / hari</span></p>
            <span class="text-xs {{ $item->available_stock > 0 ? 'muted' : 'font-semibold text-red-700 dark:text-red-300' }}">{{ $item->available_stock > 0 ? $item->available_stock.' unit tersedia' : 'Sedang habis' }}</span>
        </div>
    </div>
</article>

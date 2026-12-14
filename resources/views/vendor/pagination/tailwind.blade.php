@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="muted text-xs">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</p>
        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="btn-secondary pointer-events-none opacity-40" aria-label="Halaman sebelumnya">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-secondary" rel="prev" aria-label="Halaman sebelumnya">Sebelumnya</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element)) <span class="muted hidden px-1 sm:inline">{{ $element }}</span> @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page" class="btn-primary min-w-11 px-3" aria-label="Halaman {{ $page }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn-secondary hidden min-w-11 px-3 sm:inline-flex" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-secondary" rel="next" aria-label="Halaman berikutnya">Berikutnya</a>
            @else
                <span aria-disabled="true" class="btn-secondary pointer-events-none opacity-40" aria-label="Halaman berikutnya">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif

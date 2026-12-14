@props(['columns' => [], 'paginator' => null, 'caption' => 'Daftar data'])
<div {{ $attributes->merge(['class' => 'surface overflow-hidden']) }}>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="{{ $caption }}, geser untuk kolom lainnya">
        <table class="w-full min-w-[640px] text-left text-sm">
            <caption class="sr-only">{{ $caption }}</caption>
            <thead class="border-b border-[var(--line)] bg-[var(--soft)] text-xs">
                <tr>@foreach ($columns as $column) <th scope="col" class="px-4 py-4 font-semibold sm:px-6">{{ $column }}</th> @endforeach</tr>
            </thead>
            <tbody class="divide-y divide-[var(--line)]">{{ $slot }}</tbody>
        </table>
    </div>
    @if ($paginator && $paginator->hasPages())
        <div class="border-t border-[var(--line)] p-4 sm:px-6">{{ $paginator->onEachSide(1)->links() }}</div>
    @endif
</div>

@props(['name', 'show' => false, 'maxWidth' => '2xl', 'title' => 'Formulir KemahIn'])
@php
    $widthClass = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl', '3xl' => 'sm:max-w-3xl', '4xl' => 'sm:max-w-4xl'][$maxWidth] ?? 'sm:max-w-2xl';
@endphp
<div x-data="modalDialog(@js($name), @js((bool) $show))"
     x-on:open-modal.window="if ($event.detail === @js($name)) { show = true; }"
     x-on:close-modal.window="if ($event.detail === @js($name)) { show = false; }"
     x-on:close.stop="show = false"
     x-on:keydown.escape.window="if (show) { show = false; }"
     x-on:keydown.tab.window="trap($event)"
     x-show="show" x-cloak class="fixed inset-0 z-50 overflow-y-auto overscroll-contain p-3 sm:p-6">
    <div class="fixed inset-0 bg-[#101A14]/75" @click="show = false" aria-hidden="true"></div>
    <div class="relative flex min-h-full items-center justify-center py-5" @click.self="show = false">
        <section x-ref="panel" role="dialog" aria-modal="true" aria-label="{{ $title }}" tabindex="-1"
                 class="surface relative w-full {{ $widthClass }} shadow-lg">
            {{ $slot }}
        </section>
    </div>
</div>

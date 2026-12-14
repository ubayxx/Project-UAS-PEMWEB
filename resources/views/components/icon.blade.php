@props(['name' => 'tent'])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="square" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/> @break
        @case('moon') <path d="M20 15A8.5 8.5 0 0 1 9 4a8.5 8.5 0 1 0 11 11Z"/> @break
        @case('sun') <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/> @break
        @case('menu') <path d="M3 6h18M3 12h18M3 18h18"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('arrow') <path d="M4 12h16m-6-6 6 6-6 6"/> @break
        @case('check') <path d="m4 12 5 5L20 6"/> @break
        @case('bag') @case('backpack') <path d="M8 7V5a4 4 0 0 1 8 0v2M5 8h14v13H5zM8 13h8v5H8z"/> @break
        @case('flame') <path d="M13 3c1 5-4 6-3 10 2 0 3-2 4-3 3 2 5 5 3 8a6 6 0 0 1-10 0C3 12 10 8 13 3Z"/> @break
        @case('map') @case('compass') <circle cx="12" cy="12" r="9"/><path d="m16 8-2 6-6 2 2-6Z"/> @break
        @case('user') <circle cx="12" cy="8" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/> @break
        @default <path d="m3 20 9-17 9 17ZM12 3v17m-4 0 4-8 4 8M1 20h22"/>
    @endswitch
</svg>

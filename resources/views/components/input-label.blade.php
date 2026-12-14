@props(['value' => null])
<label {{ $attributes->merge(['class' => 'block text-sm font-semibold']) }}>{{ $value ?? $slot }}</label>

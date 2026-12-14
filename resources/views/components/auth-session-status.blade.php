@props(['status'])
@if ($status) <div role="status" {{ $attributes->merge(['class' => 'text-sm font-medium text-green-800 dark:text-green-200']) }}>{{ $status }}</div> @endif

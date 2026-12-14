@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'required' => false, 'hint' => null, 'id' => null])
@php
    $fieldId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
@endphp
<div>
    <label for="{{ $fieldId }}" class="mb-2 block text-sm font-semibold">{{ $label }} @if ($required) <span class="muted" aria-hidden="true">*</span> @endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="3" @required($required) @if ($hint) aria-describedby="{{ $fieldId }}-hint" @endif {{ $attributes->merge(['class' => 'form-input']) }}>{{ $value }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $fieldId }}" name="{{ $name }}" @required($required) @if ($hint) aria-describedby="{{ $fieldId }}-hint" @endif {{ $attributes->merge(['class' => 'form-input']) }}>
            <option value="">Pilih {{ mb_strtolower($label) }}</option>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" @if (! in_array($type, ['file', 'password'])) value="{{ $value }}" @endif @required($required) @if ($hint) aria-describedby="{{ $fieldId }}-hint" @endif {{ $attributes->merge(['class' => 'form-input']) }}>
    @endif
    @if ($hint) <p id="{{ $fieldId }}-hint" class="muted mt-2 text-xs leading-relaxed">{{ $hint }}</p> @endif
    @error($errorKey) <p class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
</div>

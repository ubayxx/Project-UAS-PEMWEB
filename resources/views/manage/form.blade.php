<form method="POST" action="{{ $record ? route($resource.'.update', $record) : route($resource.'.store') }}" enctype="multipart/form-data" class="p-5 sm:p-7">
    @csrf
    @if($record) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $context }}">
    <div class="mb-6 flex items-center justify-between gap-4"><h2 class="section-title text-2xl">{{ $record ? 'Edit' : 'Tambah' }} {{ strtolower($resourceLabel) }}</h2><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button></div>
    @if($errors->any() && old('_modal') === $context)<div role="alert" class="mb-5 rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">Periksa isian di bawah. Ada yang perlu dibetulkan.<ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach($fields as $field)
            @php
                $fieldType = $field['type'] ?? 'text';
                $value = $fieldType === 'password' || $fieldType === 'file' ? null : (old('_modal') === $context ? old($field['name'], data_get($record, $field['name'])) : data_get($record, $field['name']));
            @endphp
            <div class="{{ in_array($fieldType, ['textarea', 'file']) ? 'sm:col-span-2' : '' }}">
                <x-field :id="$context.'-'.$field['name']" :name="$field['name']" :label="$field['label']" :type="$fieldType" :value="$value" :options="$field['options'] ?? []" :required="($field['required'] ?? false) && !($record && $fieldType === 'password')" :min="$field['min'] ?? null" :step="$field['step'] ?? null" :accept="$field['accept'] ?? null" :autocomplete="$fieldType === 'password' ? 'new-password' : ($field['name'] === 'phone' ? 'tel' : null)" :minlength="$fieldType === 'password' ? 8 : null" :hint="$fieldType === 'password' && $record ? 'Kosongkan jika kata sandi tetap sama.' : ($field['hint'] ?? $field['help'] ?? null)" />
            </div>
        @endforeach
    </div>
    <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-5 dark:border-stone-700"><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Batal</button><button type="submit" class="btn-primary">Simpan {{ strtolower($resourceLabel) }}</button></div>
</form>

@php($resourceLabel = str_replace('Kelola ', '', $title))
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Ruang pengelolaan</p><h1 class="section-title">{{ $title }}</h1><p class="muted mt-2">{{ $description }}</p></div>
            <button type="button" class="btn-primary" x-data x-on:click="$dispatch('open-modal', 'create')">Tambah {{ strtolower($resourceLabel) }}</button>
        </div>
    </x-slot>
    <div class="page-shell py-8 sm:py-10">
        <form method="GET" action="{{ route($resource.'.index') }}" class="mb-6 flex flex-wrap gap-3">
            <label for="manage-search" class="sr-only">Cari {{ strtolower($resourceLabel) }}</label>
            <input id="manage-search" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Cari {{ strtolower($resourceLabel) }}…" class="form-input min-w-0 flex-1 sm:max-w-sm">
            <button class="btn-secondary">Cari</button>
            @if(request()->filled('q'))<a class="btn-secondary" href="{{ route($resource.'.index') }}">Reset</a>@endif
        </form>
        <x-table :columns="array_merge($columns, ['actions' => 'Tindakan'])" :paginator="$records">
            @forelse($records as $record)
                <tr class="border-b border-stone-200/70 dark:border-stone-700">
                    @foreach($columns as $attribute => $label)
                        <td class="px-4 py-4 {{ $loop->first ? 'font-semibold' : '' }}">
                            @if($attribute === 'image')
                                <img src="{{ $record->image_url }}" alt="{{ $record->name }}" class="h-14 w-20 rounded-md object-cover" loading="lazy">
                            @elseif($attribute === 'daily_price')
                                Rp{{ number_format(data_get($record, $attribute), 0, ',', '.') }}
                            @elseif($attribute === 'role')
                                <x-status-badge :status="$record->role" />
                            @else
                                {{ data_get($record, $attribute) ?? 'Belum diisi' }}
                            @endif
                        </td>
                    @endforeach
                    <td class="px-4 py-3"><div class="flex gap-2" x-data>
                        <button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'read-{{ $record->id }}')">Detail</button>
                        <button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'edit-{{ $record->id }}')">Edit</button>
                        <button type="button" class="btn-danger" x-on:click="$dispatch('open-modal', 'delete-{{ $record->id }}')">Hapus</button>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="px-6 py-14 text-center"><h2 class="font-serif text-2xl">Belum ada yang masuk daftar.</h2><p class="muted mt-2">{{ request()->filled('q') ? 'Coba kata kunci lain atau reset pencarian.' : 'Mulai dengan tombol tambah di atas.' }}</p></td></tr>
            @endforelse
        </x-table>
    </div>
    <x-modal name="create" :show="old('_modal') === 'create'" title="Tambah {{ strtolower($resourceLabel) }}" focusable>
        @include('manage.form', ['record' => null, 'context' => 'create'])
    </x-modal>
    @foreach($records as $record)
        <x-modal name="edit-{{ $record->id }}" :show="old('_modal') === 'edit-'.$record->id" title="Edit {{ strtolower($resourceLabel) }}" focusable>
            @include('manage.form', ['record' => $record, 'context' => 'edit-'.$record->id])
        </x-modal>
        <x-modal name="read-{{ $record->id }}" title="Detail {{ strtolower($resourceLabel) }}" focusable>
            <div class="p-5 sm:p-7"><div class="mb-6 flex items-center justify-between gap-4"><h2 class="section-title text-2xl">{{ $record->name }}</h2><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button></div>
                @if($resource === 'items')<img src="{{ $record->image_url }}" alt="{{ $record->name }}" class="mb-6 aspect-video w-full rounded-md object-cover">@endif
                <dl class="grid gap-4 sm:grid-cols-2">
                    @foreach($fields as $field)
                        @if(!in_array($field['type'] ?? 'text', ['password', 'file']))
                            <div class="min-w-0"><dt class="muted text-sm">{{ $field['label'] }}</dt><dd class="mt-1 break-words font-medium">{{ ($field['options'] ?? [])[data_get($record, $field['name'])] ?? data_get($record, $field['name']) ?? 'Belum diisi' }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </div>
        </x-modal>
        <x-delete-modal name="delete-{{ $record->id }}" :action="route($resource.'.destroy', $record)" :title="'Hapus '.$record->name.'?'" description="Data yang dihapus tidak bisa dikembalikan. Data yang masih terhubung dengan transaksi perlu disimpan." />
    @endforeach
</x-app-layout>

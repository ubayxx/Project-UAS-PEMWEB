@php
    $hasOldInput = old('_modal') === $context;
    $locked = $record && ($record->payment || in_array($record->status, ['rented', 'returned']));
    $selectedItems = $hasOldInput && !$locked ? old('items', []) : ($record ? $record->items->map(fn($item) => ['item_id'=>(string)$item->id, 'qty'=>$item->pivot->qty])->values()->all() : [['item_id'=>(string)request('item',''), 'qty'=>1]]);
    $selectedItems = collect(is_array($selectedItems) ? $selectedItems : [])
        ->filter(fn($item) => is_array($item))
        ->values()
        ->map(fn($item, $index) => ['key' => $index, 'item_id' => is_scalar($item['item_id'] ?? '') ? (string)($item['item_id'] ?? '') : '', 'qty' => is_scalar($item['qty'] ?? 1) ? $item['qty'] ?? 1 : 1])
        ->all();
    if ($selectedItems === []) {
        $selectedItems = [['key' => 0, 'item_id' => '', 'qty' => 1]];
    }
    $transitions = ['pending' => ['approved', 'cancelled', 'rejected'], 'approved' => ['rented', 'cancelled', 'rejected'], 'rented' => ['returned'], 'returned' => [], 'cancelled' => [], 'rejected' => []];
    $availableStatuses = $record ? array_intersect_key($statuses, array_flip([$record->status, ...($transitions[$record->status] ?? [])])) : ['pending' => $statuses['pending']];
@endphp
<form method="POST" action="{{ $record ? route('rentals.update',$record) : route('rentals.store') }}" class="p-5 sm:p-7" x-data="{ rows: {{ Js::from($selectedItems) }}, nextKey: {{ count($selectedItems) }}, locked: {{ $locked ? 'true':'false' }} }">
    @csrf @if($record) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $context }}">
    <div class="mb-6 flex items-center justify-between gap-4"><h2 class="section-title text-2xl">{{ $record ? 'Edit penyewaan' : 'Rencanakan kemahmu' }}</h2><button class="btn-secondary" type="button" x-on:click="$dispatch('close')">Tutup</button></div>
    @if($errors->any() && $hasOldInput)<div role="alert" class="mb-5 rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"><p>Rencana belum tersimpan. Cek lagi isian berikut.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($locked)<p class="mb-5 rounded-md bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">Penyewaan sudah diproses atau memiliki pembayaran. Penyewa, tanggal, dan perlengkapan tetap mengikuti pesanan awal.</p>@endif
    <div class="grid gap-5 sm:grid-cols-2">
        @if($canManageRentals)<div class="sm:col-span-2"><x-field :id="$context.'-user'" name="user_id" label="Penyewa" type="select" :value="$hasOldInput && !$locked ? old('user_id') : $record?->user_id" :disabled="$locked" :options="$users->pluck('name','id')->all()" required /></div>@endif
        <x-field :id="$context.'-start'" name="start_date" label="Tanggal ambil" type="date" :value="$hasOldInput && !$locked ? old('start_date') : $record?->start_date->format('Y-m-d')" :disabled="$locked" required />
        <x-field :id="$context.'-end'" name="end_date" label="Tanggal kembali" type="date" :value="$hasOldInput && !$locked ? old('end_date') : $record?->end_date->format('Y-m-d')" :disabled="$locked" required />
        @if($canManageRentals)<div class="sm:col-span-2"><x-field :id="$context.'-status'" name="status" label="Status penyewaan" type="select" :options="$availableStatuses" :value="$hasOldInput ? old('status') : ($record?->status ?? 'pending')" required /></div>@endif
    </div>
    @if($locked)
        @if($canManageRentals)<input type="hidden" name="user_id" value="{{ $record->user_id }}">@endif
        <input type="hidden" name="start_date" value="{{ $record->start_date->format('Y-m-d') }}">
        <input type="hidden" name="end_date" value="{{ $record->end_date->format('Y-m-d') }}">
    @endif
    <fieldset class="mt-6"><legend class="mb-3 font-semibold">Perlengkapan yang dibawa</legend>
        <div class="space-y-3">
            <template x-for="(row, index) in rows" :key="row.key">
                <div class="grid grid-cols-[minmax(0,1fr)_5rem] items-end gap-3 rounded-md border border-stone-200 p-3 dark:border-stone-700">
                    <label class="min-w-0 text-sm">Barang<select class="form-input mt-1 w-full" :name="'items['+index+'][item_id]'" x-model="row.item_id" :disabled="locked" required><option value="">Pilih perlengkapan</option>@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->name }} · Rp{{ number_format($item->daily_price,0,',','.') }}/hari</option>@endforeach</select></label>
                    <label class="text-sm">Jumlah<input type="number" class="form-input mt-1 w-full" min="1" step="1" :name="'items['+index+'][qty]'" x-model="row.qty" :disabled="locked" required></label>
                    <template x-if="locked"><input type="hidden" :name="'items['+index+'][item_id]'" :value="row.item_id"></template>
                    <template x-if="locked"><input type="hidden" :name="'items['+index+'][qty]'" :value="row.qty"></template>
                    <button class="justify-self-start text-sm font-semibold text-red-700 underline dark:text-red-300 min-h-11" type="button" x-show="rows.length > 1 && !locked" x-on:click="rows.splice(index, 1)">Hapus baris</button>
                </div>
            </template>
        </div>
        <button type="button" class="btn-secondary mt-3" x-show="!locked" x-on:click="rows.push({key:nextKey++,item_id:'',qty:1})">Tambah perlengkapan</button>
        <p class="muted mt-3 text-xs">Harga dihitung per hari, termasuk hari ambil dan kembali. Stok diperiksa untuk tanggal pilihanmu saat disimpan.</p>
    </fieldset>
    <div class="mt-5"><x-field :id="$context.'-notes'" name="notes" label="Catatan (opsional)" type="textarea" :value="$hasOldInput ? old('notes') : $record?->notes" /></div>
    <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-5 dark:border-stone-700"><button class="btn-secondary" type="button" x-on:click="$dispatch('close')">Batal</button><button class="btn-primary" type="submit">Simpan penyewaan</button></div>
</form>

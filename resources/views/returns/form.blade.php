@php
    $hasOldInput = old('_modal') === $context;
@endphp
<form method="POST" action="{{ route('rentals.returns.store', $record) }}" enctype="multipart/form-data" class="p-5 sm:p-7">
    @csrf
    <input type="hidden" name="_modal" value="{{ $context }}">
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <p class="eyebrow">Pemeriksaan barang</p>
            <h2 class="section-title text-2xl">Catat pengembalian</h2>
        </div>
        <button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button>
    </div>
    @if($errors->any() && $hasOldInput)
        <div role="alert" class="mb-5 rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">
            <p>Pengembalian belum tersimpan. Periksa kembali isian berikut.</p>
            <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="mb-5 rounded-md bg-stone-100 p-4 text-sm dark:bg-stone-800">
        Denda keterlambatan dihitung otomatis: total tarif harian perlengkapan dikalikan jumlah hari setelah tanggal kembali.
    </div>
    <div class="space-y-5">
        <x-field :id="$context.'-returned-at'" name="returned_at" label="Waktu pengembalian" type="datetime-local" :value="$hasOldInput ? old('returned_at') : now()->format('Y-m-d\TH:i')" :max="now()->format('Y-m-d\TH:i')" required />
        <x-field :id="$context.'-damage-fee'" name="damage_fee" label="Biaya kerusakan (Rp)" type="number" :value="$hasOldInput ? old('damage_fee') : 0" min="0" max="9999999999.99" step="0.01" required hint="Isi 0 jika tidak ada biaya kerusakan." />
        <x-field :id="$context.'-condition-notes'" name="condition_notes" label="Catatan kondisi barang" type="textarea" :value="$hasOldInput ? old('condition_notes') : ''" required />
        <x-field :id="$context.'-condition-photo'" name="condition_photo" label="Foto kondisi (opsional)" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG, atau WebP. Maksimal 3 MB. Pilih ulang foto jika formulir gagal tersimpan." />
    </div>
    <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-5 dark:border-stone-700">
        <button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Batal</button>
        <button class="btn-primary" type="submit">Simpan pengembalian</button>
    </div>
</form>

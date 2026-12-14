@php
    $hasOldInput = old('_modal') === $context;
    $rentalOptions = $rentals->filter(fn($rental) => !$rental->payment)->mapWithKeys(fn($rental)=>[$rental->id=>$rental->code.' · '.$rental->user->name.' · Rp'.number_format($rental->total_price,0,',','.')])->all();
    $selectedRental = $hasOldInput ? old('rental_id') : ($record?->rental_id ?? request('rental'));
@endphp
<form method="POST" action="{{ $record ? route('payments.update',$record) : route('payments.store') }}" enctype="multipart/form-data" class="p-5 sm:p-7">
    @csrf @if($record) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $context }}">
    <div class="mb-6 flex items-center justify-between gap-4"><h2 class="section-title text-2xl">{{ $record ? 'Perbarui pembayaran' : 'Catat pembayaran' }}</h2><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button></div>
    @if($errors->any() && $hasOldInput)<div role="alert" class="mb-5 rounded-md bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"><p>Bukti belum tersimpan. Cek lagi isian berikut.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="space-y-5">
        @if($record)<div class="rounded-md border border-stone-200 p-4 dark:border-stone-700"><p class="font-semibold">{{ $record->rental->code }}</p><p class="muted mt-1">Jumlah bayar: Rp{{ number_format($record->amount,0,',','.') }}</p></div><input type="hidden" name="rental_id" value="{{ $record->rental_id }}">
        @else<x-field :id="$context.'-rental'" name="rental_id" label="Penyewaan" type="select" :options="$rentalOptions" :value="$selectedRental" required hint="Jumlah pembayaran mengikuti total penyewaan. Satu pembayaran untuk satu penyewaan." />@endif
        <x-field :id="$context.'-method'" name="method" label="Metode pembayaran" type="select" :options="$canVerifyPayments ? $methods : array_diff_key($methods, ['cash'=>true])" :value="$hasOldInput ? old('method') : ($record?->method ?? 'transfer_bank')" required />
        <x-field :id="$context.'-proof'" name="proof_image" label="Bukti pembayaran" type="file" accept="image/jpeg,image/png,image/webp" :required="!$canVerifyPayments && (!$record?->proof_image || $record?->status === 'rejected')" hint="JPG, PNG, atau WebP. Maksimal 3 MB. Pilih ulang file jika formulir gagal tersimpan." />
        @if($record?->proof_url)<a href="{{ $record->proof_url }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm underline">Lihat bukti sebelumnya</a>@endif
        @if($canVerifyPayments)
            <x-field :id="$context.'-status'" name="status" label="Status pembayaran" type="select" :options="$statuses" :value="$hasOldInput ? old('status') : ($record?->status ?? 'pending')" required />
            <x-field :id="$context.'-reason'" name="reject_reason" label="Alasan penolakan" type="textarea" :value="$hasOldInput ? old('reject_reason') : $record?->reject_reason" hint="Wajib diisi jika bukti pembayaran ditolak." />
        @else<p class="muted text-sm">Bukti yang dikirim akan diperiksa oleh kasir. Cek statusnya lagi sebelum mengambil perlengkapan.</p>@endif
    </div>
    <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-5 dark:border-stone-700"><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Batal</button><button class="btn-primary" type="submit">Simpan pembayaran</button></div>
</form>

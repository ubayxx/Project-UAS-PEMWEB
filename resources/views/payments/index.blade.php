<x-app-layout>
    <x-slot name="title">Pembayaran</x-slot>
    <x-slot name="header"><div class="flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">Urusan sebelum berangkat</p><h1 class="section-title">Pembayaran</h1><p class="muted mt-2">Simpan bukti bayar, lalu tunggu kabar dari kasir.</p></div><button type="button" class="btn-primary" x-data x-on:click="$dispatch('open-modal', 'create')">Catat pembayaran</button></div></x-slot>
    <div class="page-shell py-8 sm:py-10">
        <form method="GET" action="{{ route('payments.index') }}" class="mb-6 grid gap-3 sm:flex sm:flex-wrap">
            <label class="sr-only" for="payment-search">Cari kode penyewaan</label><input id="payment-search" class="form-input sm:max-w-xs" type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode penyewaan…" maxlength="120">
            <label class="sr-only" for="payment-status">Status pembayaran</label><select id="payment-status" class="form-input sm:max-w-xs" name="status"><option value="">Semua status</option>@foreach($statuses as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select><button class="btn-secondary">Terapkan</button>@if(request()->hasAny(['q','status']))<a class="btn-secondary" href="{{ route('payments.index') }}">Reset</a>@endif
        </form>
        <x-table :columns="['rental'=>'Penyewaan','method'=>'Metode','amount'=>'Jumlah','status'=>'Status','actions'=>'Tindakan']" :paginator="$records">
            @forelse($records as $record)
                <tr class="border-b border-stone-200/70 dark:border-stone-700"><td class="px-4 py-4"><span class="font-semibold">{{ $record->rental->code }}</span><span class="muted mt-1 block text-xs">{{ $record->rental->user->name }}</span></td><td class="px-4 py-4">{{ $methods[$record->method] ?? $record->method }}</td><td class="px-4 py-4 font-semibold whitespace-nowrap">Rp{{ number_format($record->amount,0,',','.') }}</td><td class="px-4 py-4"><x-status-badge :status="$record->status" /></td>
                    <td class="px-4 py-3"><div class="flex gap-2" x-data><button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'read-{{ $record->id }}')">Detail</button>@if($canVerifyPayments || $record->status !== 'verified')<button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'edit-{{ $record->id }}')">{{ $canVerifyPayments ? 'Periksa' : 'Edit' }}</button>@if($record->status !== 'verified')<button type="button" class="btn-danger" x-on:click="$dispatch('open-modal', 'delete-{{ $record->id }}')">Hapus</button>@endif @endif</div></td></tr>
            @empty
                <tr><td colspan="5" class="px-6 py-14 text-center"><h2 class="font-serif text-2xl">Belum ada bukti bayar di sini.</h2><p class="muted mt-2">{{ request()->hasAny(['q','status']) ? 'Coba kata kunci atau status yang lain.' : 'Punya penyewaan yang menunggu? Catat pembayarannya lewat tombol di atas.' }}</p></td></tr>
            @endforelse
        </x-table>
    </div>
    <x-modal name="create" :show="old('_modal') === 'create' || (request()->filled('rental') && !$errors->any())" title="Catat pembayaran" focusable>@include('payments.form',['record'=>null,'context'=>'create'])</x-modal>
    @foreach($records as $record)
        @if($canVerifyPayments || $record->status !== 'verified')
            <x-modal name="edit-{{ $record->id }}" :show="old('_modal') === 'edit-'.$record->id" title="Perbarui pembayaran" focusable>@include('payments.form',['record'=>$record,'context'=>'edit-'.$record->id])</x-modal>
            @if($record->status !== 'verified')
                <x-delete-modal name="delete-{{ $record->id }}" :action="route('payments.destroy',$record)" title="Hapus catatan pembayaran?" description="Bukti bayar ini akan dihapus. Penyewaanmu tetap tercatat dan bisa dibayar kembali." />
            @endif
        @endif
        <x-modal name="read-{{ $record->id }}" :title="'Pembayaran '.$record->rental->code" focusable>
            <div class="p-5 sm:p-7"><div class="mb-6 flex items-center justify-between gap-4"><h2 class="section-title text-2xl">{{ $record->rental->code }}</h2><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button></div>
                <dl class="grid gap-5 sm:grid-cols-2"><div><dt class="muted text-sm">Penyewa</dt><dd class="mt-1 font-semibold">{{ $record->rental->user->name }}</dd></div><div><dt class="muted text-sm">Jumlah bayar</dt><dd class="mt-1 font-semibold">Rp{{ number_format($record->amount,0,',','.') }}</dd></div><div><dt class="muted text-sm">Metode</dt><dd class="mt-1">{{ $methods[$record->method] ?? $record->method }}</dd></div><div><dt class="muted mb-1 text-sm">Status</dt><dd><x-status-badge :status="$record->status" /></dd></div><div><dt class="muted text-sm">Diperiksa oleh</dt><dd class="mt-1">{{ $record->verifier?->name ?? 'Belum diperiksa kasir' }}</dd></div><div><dt class="muted text-sm">Tanggal bayar</dt><dd class="mt-1">{{ $record->paid_at?->format('d M Y H:i') ?? 'Belum tercatat' }}</dd></div></dl>
                @if($record->reject_reason)<p class="mt-5 rounded-md bg-red-50 p-4 text-red-800 dark:bg-red-950 dark:text-red-200">{{ $record->reject_reason }}</p>@endif
                @if($record->proof_url)<a href="{{ $record->proof_url }}" target="_blank" rel="noopener" class="mt-6 block"><img src="{{ $record->proof_url }}" alt="Bukti pembayaran {{ $record->rental->code }}" class="max-h-96 w-full rounded-md object-contain"><span class="mt-2 block text-sm underline">Buka bukti pembayaran</span></a>@else<p class="muted mt-6">Bukti pembayaran belum tersedia.</p>@endif
            </div>
        </x-modal>
    @endforeach
</x-app-layout>

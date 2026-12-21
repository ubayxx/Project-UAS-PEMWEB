<x-app-layout>
    <x-slot name="title">Penyewaan</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">Catatan perjalanan</p><h1 class="section-title">{{ auth()->user()->hasRole('penyewa') ? 'Penyewaan saya' : 'Penyewaan' }}</h1><p class="muted mt-2">Dari pilih perlengkapan sampai pulang dengan cerita.</p></div>
            @if($canCreateRentals)<button class="btn-primary" type="button" x-data x-on:click="$dispatch('open-modal', 'create')">Buat penyewaan</button>@endif
        </div>
    </x-slot>
    <div class="page-shell py-8 sm:py-10">
        <form method="GET" action="{{ route('rentals.index') }}" class="mb-6 grid gap-3 sm:flex sm:flex-wrap">
            <label class="sr-only" for="rental-search">Cari kode penyewaan</label><input class="form-input sm:max-w-xs" id="rental-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode penyewaan…" maxlength="120">
            <label class="sr-only" for="rental-status">Status penyewaan</label><select id="rental-status" class="form-input sm:max-w-xs" name="status"><option value="">Semua status</option>@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="btn-secondary">Terapkan</button>@if(request()->hasAny(['q','status']))<a class="btn-secondary" href="{{ route('rentals.index') }}">Reset</a>@endif
        </form>
        <x-table :columns="['code'=>'Kode / penyewa', 'dates'=>'Tanggal', 'items'=>'Perlengkapan', 'total'=>'Total', 'status'=>'Status', 'actions'=>'Tindakan']" :paginator="$records">
            @forelse($records as $record)
                <tr class="border-b border-stone-200/70 dark:border-stone-700">
                    <td class="px-4 py-4"><span class="font-semibold">{{ $record->code }}</span><span class="muted mt-1 block text-xs">{{ $record->user->name }}</span></td>
                    <td class="px-4 py-4 text-sm whitespace-nowrap">{{ $record->start_date->format('d M Y') }}<br><span class="muted">s.d. {{ $record->end_date->format('d M Y') }}</span></td>
                    <td class="px-4 py-4 text-sm">@foreach($record->items as $item)<span class="block">{{ $item->pivot->qty }} × {{ $item->name }}</span>@endforeach</td>
                    <td class="px-4 py-4 font-semibold whitespace-nowrap">Rp{{ number_format($record->total_price,0,',','.') }}</td>
                    <td class="px-4 py-4"><x-status-badge :status="$record->status" /></td>
                    <td class="px-4 py-3"><div class="flex flex-wrap gap-2" x-data>
                        <button class="btn-secondary" type="button" x-on:click="$dispatch('open-modal', 'read-{{ $record->id }}')">Detail</button>
                        @if($canManageReturns && $record->status === 'rented' && !$record->returnRecord)
                            <button class="btn-primary" type="button" x-on:click="$dispatch('open-modal', 'return-{{ $record->id }}')">Catat pengembalian</button>
                        @endif
                        @if($canManageRentals || (auth()->user()->hasRole('penyewa') && auth()->id() === $record->user_id && $record->status === 'pending' && !$record->payment))
                            <button class="btn-secondary" type="button" x-on:click="$dispatch('open-modal', 'edit-{{ $record->id }}')">Edit</button>
                            @if(!$record->payment && !$record->returnRecord && !in_array($record->status, ['rented', 'returned']))<button class="btn-danger" type="button" x-on:click="$dispatch('open-modal', 'delete-{{ $record->id }}')">Hapus</button>@endif
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-14 text-center"><h2 class="font-serif text-2xl">Belum ada perjalanan tercatat.</h2><p class="muted mt-2">{{ request()->hasAny(['q','status']) ? 'Coba longgarkan filter pencarianmu.' : 'Pilih perlengkapan di katalog, lalu buat penyewaan pertamamu.' }}</p><a class="btn-secondary mt-5" href="{{ route('catalog.index') }}">Lihat perlengkapan</a></td></tr>
            @endforelse
        </x-table>
    </div>
    @if($canCreateRentals)
        <x-modal name="create" :show="old('_modal') === 'create' || (request()->filled('item') && !$errors->any())" title="Buat penyewaan" focusable>
            @include('rentals.form', ['record'=>null,'context'=>'create'])
        </x-modal>
    @endif
    @foreach($records as $record)
        @if($canManageRentals || (auth()->user()->hasRole('penyewa') && auth()->id() === $record->user_id && $record->status === 'pending' && !$record->payment))
            <x-modal name="edit-{{ $record->id }}" :show="old('_modal') === 'edit-'.$record->id" title="Edit penyewaan" focusable>@include('rentals.form', ['record'=>$record,'context'=>'edit-'.$record->id])</x-modal>
            @if(!$record->payment && !$record->returnRecord && !in_array($record->status, ['rented', 'returned']))
                <x-delete-modal name="delete-{{ $record->id }}" :action="route('rentals.destroy', $record)" :title="'Hapus penyewaan '.$record->code.'?'" description="Daftar perlengkapan dan tanggal sewa ini akan dihapus. Kamu bisa membuat penyewaan baru nanti." />
            @endif
        @endif
        @if($canManageReturns && $record->status === 'rented' && !$record->returnRecord)
            <x-modal name="return-{{ $record->id }}" :show="old('_modal') === 'return-'.$record->id" :title="'Catat pengembalian '.$record->code" focusable>@include('returns.form', ['record'=>$record,'context'=>'return-'.$record->id])</x-modal>
        @endif
        <x-modal name="read-{{ $record->id }}" :title="'Detail '.$record->code" focusable>
            <div class="p-5 sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-3"><div><p class="eyebrow">Catatan penyewaan</p><h2 class="section-title text-2xl">{{ $record->code }}</h2></div><button type="button" class="btn-secondary" x-on:click="$dispatch('close')">Tutup</button></div>
                <div class="ticket mb-6 bg-stone-100 p-5 dark:bg-stone-800"><div class="flex flex-wrap items-center justify-between gap-3"><p class="font-semibold">{{ $record->user->name }}</p><x-status-badge :status="$record->status" /></div><div class="mt-4 flex items-center gap-5"><div class="shrink-0 bg-white p-2" aria-label="Kode QR penyewaan {{ $record->code }}">{!! QrCode::format('svg')->size(88)->margin(1)->generate($record->code) !!}</div><p class="muted">Tunjukkan kode ini ke staf saat mengambil perlengkapan.</p></div><p class="muted mt-3">{{ $record->start_date->format('d M Y') }} sampai {{ $record->end_date->format('d M Y') }}</p></div>
                <ul class="divide-y divide-stone-200 dark:divide-stone-700">
                    @foreach($record->items as $item)
                        <li class="flex flex-wrap items-center justify-between gap-4 py-3">
                            <span>{{ $item->pivot->qty }} × {{ $item->name }}<small class="muted block">Rp{{ number_format($item->pivot->price_per_day,0,',','.') }} / hari</small></span>
                            <div class="flex items-center gap-3">
                                <strong>Rp{{ number_format($item->pivot->subtotal,0,',','.') }}</strong>
                                @if($record->status === 'returned' && auth()->user()->hasRole('penyewa') && auth()->id() === $record->user_id)
                                    @if($record->reviews->contains('item_id', $item->id))
                                        <span class="muted text-xs">Sudah diulas</span>
                                    @else
                                        <a class="text-link text-sm" href="{{ route('item-reviews.create', [$record, $item]) }}">Beri ulasan</a>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4 flex justify-between gap-4 border-t border-stone-300 pt-4 text-lg dark:border-stone-600"><span>Total sewa</span><strong>Rp{{ number_format($record->total_price,0,',','.') }}</strong></div>
                @if($record->notes)<p class="muted mt-5 whitespace-pre-line">{{ $record->notes }}</p>@endif
                @if($record->returnRecord)
                    @php($return = $record->returnRecord)
                    <section class="mt-6 rounded-md border border-stone-200 p-4 dark:border-stone-700">
                        <h3 class="font-semibold">Catatan pengembalian</h3>
                        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="muted">Dikembalikan</dt><dd class="mt-1">{{ $return->returned_at->format('d M Y H:i') }}</dd></div>
                            <div><dt class="muted">Diperiksa oleh</dt><dd class="mt-1">{{ $return->checker?->name ?? 'Staf gudang' }}</dd></div>
                            <div><dt class="muted">Hari terlambat</dt><dd class="mt-1">{{ $return->late_days }} hari</dd></div>
                            <div><dt class="muted">Denda keterlambatan</dt><dd class="mt-1">Rp{{ number_format($return->fine_amount,0,',','.') }}</dd></div>
                            <div><dt class="muted">Biaya kerusakan</dt><dd class="mt-1">Rp{{ number_format($return->damage_fee,0,',','.') }}</dd></div>
                            <div><dt class="muted">Total biaya tambahan</dt><dd class="mt-1 font-semibold">Rp{{ number_format((float) $return->fine_amount + (float) $return->damage_fee,0,',','.') }}</dd></div>
                        </dl>
                        <p class="mt-4 whitespace-pre-line text-sm">{{ $return->condition_notes }}</p>
                        @if($return->condition_photo_url)
                            <a href="{{ $return->condition_photo_url }}" target="_blank" rel="noopener" class="mt-4 block">
                                <img src="{{ $return->condition_photo_url }}" alt="Foto kondisi pengembalian {{ $record->code }}" class="max-h-80 w-full rounded-md object-contain">
                                <span class="mt-2 block text-sm underline">Buka foto kondisi</span>
                            </a>
                        @endif
                    </section>
                @endif
                @if($record->payment)<div class="mt-5 flex flex-wrap items-center gap-3"><span class="muted text-sm">Pembayaran</span><x-status-badge :status="$record->payment->status" /></div>
                @elseif(auth()->user()->hasAnyRole(['penyewa','kasir','superadmin']) && !in_array($record->status,['cancelled','rejected','returned']))<a class="btn-primary mt-6" href="{{ route('payments.index', ['rental'=>$record->id]) }}">Lanjut pembayaran</a>@endif
            </div>
        </x-modal>
    @endforeach
</x-app-layout>

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveRentalRequest;
use App\Models\Item;
use App\Models\Rental;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RentalController extends Controller
{
    /** @var array<string, string> */
    private const STATUSES = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rented' => 'Sedang disewa',
        'returned' => 'Dikembalikan',
        'cancelled' => 'Dibatalkan',
        'rejected' => 'Ditolak',
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['superadmin', 'kasir', 'staf_gudang', 'penyewa']), 403);

        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:' . implode(',', array_keys(self::STATUSES))],
        ]);

        $isRenter = ! $request->user()->hasAnyRole(['superadmin', 'kasir', 'staf_gudang']);
        $search = $request->string('q')->trim()->toString();

        $records = Rental::with([
            'user',
            'items.category',
            'payment',
            'returnRecord.checker',
            'reviews',
        ])
            ->when($isRenter, fn (Builder $query): Builder => $query->where('user_id', $request->user()->id))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('name', 'like', '%' . $search . '%'));
            }))
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->where('status', $request->string('status')->toString()))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('rentals.index', [
            'records' => $records,
            'items' => Item::with('category')->orderBy('name')->get(),
            'users' => $isRenter ? collect() : User::role('penyewa')->orderBy('name')->get(),
            'canManageRentals' => $request->user()->hasAnyRole(['superadmin', 'staf_gudang']),
            'canManageReturns' => $request->user()->hasAnyRole(['superadmin', 'staf_gudang']),
            'canCreateRentals' => $request->user()->hasAnyRole(['superadmin', 'staf_gudang', 'penyewa']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(SaveRentalRequest $request): RedirectResponse
    {
        $this->saveRental($request);

        return redirect()->route('rentals.index')->with('success', 'Penyewaan berhasil dibuat.');
    }

    public function update(SaveRentalRequest $request, Rental $rental): RedirectResponse
    {
        $this->saveRental($request, $rental);

        return redirect()->route('rentals.index')->with('success', 'Penyewaan berhasil diperbarui.');
    }

    public function destroy(Request $request, Rental $rental): RedirectResponse
    {
        DB::transaction(function () use ($request, $rental): void {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $this->authorizeMutation($request->user(), $rental);

            if ($rental->payment()->exists() || $rental->returnRecord()->exists() || in_array($rental->status, ['rented', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'rental' => 'Penyewaan yang sudah diproses atau memiliki pembayaran tidak dapat dihapus.',
                ]);
            }

            $rental->delete();
        }, 3);

        return redirect()->route('rentals.index')->with('success', 'Penyewaan berhasil dihapus.');
    }

    private function authorizeMutation(User $user, Rental $rental): void
    {
        if ($user->hasAnyRole(['superadmin', 'staf_gudang'])) {
            return;
        }

        abort_unless(
            $user->hasRole('penyewa')
            && $rental->user_id === $user->id
            && $rental->status === 'pending'
            && ! $rental->payment()->exists(),
            403
        );
    }

    private function saveRental(SaveRentalRequest $request, ?Rental $existingRental = null): Rental
    {
        return DB::transaction(function () use ($request, $existingRental): Rental {
            $data = $request->validated();
            $canManage = $request->user()->hasAnyRole(['superadmin', 'staf_gudang']);

            $rental = $existingRental === null
                ? new Rental
                : Rental::with(['items', 'payment', 'returnRecord'])
                    ->lockForUpdate()
                    ->findOrFail($existingRental->id);

            if ($rental->exists) {
                $this->authorizeMutation($request->user(), $rental);
            }

            $userId = $canManage ? (int) $data['user_id'] : $request->user()->id;

            if ($canManage && ! User::findOrFail($userId)->hasRole('penyewa')) {
                throw ValidationException::withMessages([
                    'user_id' => 'Pilih pengguna dengan role penyewa.',
                ]);
            }

            $status = $canManage ? $data['status'] : 'pending';

            if (! $rental->exists && $status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Penyewaan baru harus berstatus menunggu.',
                ]);
            }

            if ($rental->exists && $rental->status !== $status) {
                $transitions = [
                    'pending' => ['approved', 'cancelled', 'rejected'],
                    'approved' => ['rented', 'cancelled', 'rejected'],
                    'rented' => [],
                    'returned' => [],
                    'cancelled' => [],
                    'rejected' => [],
                ];

                if (! in_array($status, $transitions[$rental->status], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Perubahan status ini tidak sesuai tahap penyewaan.',
                    ]);
                }
            }

            $startDate = CarbonImmutable::parse($data['start_date']);
            $endDate = CarbonImmutable::parse($data['end_date']);
            $rentalDays = (int) $startDate->diffInDays($endDate) + 1;

            $requestedItems = collect($data['items'])
                ->mapWithKeys(fn (array $item): array => [
                    (int) $item['item_id'] => (int) $item['qty'],
                ])
                ->sortKeys();

            if ($rental->exists && ($rental->payment !== null || in_array($rental->status, ['rented', 'returned'], true))) {
                $existingItems = $rental->items
                    ->mapWithKeys(fn (Item $item): array => [
                        $item->id => (int) $item->pivot->qty,
                    ])
                    ->sortKeys();

                if (
                    $rental->user_id !== $userId
                    || $rental->start_date->format('Y-m-d') !== $data['start_date']
                    || $rental->end_date->format('Y-m-d') !== $data['end_date']
                    || $existingItems->all() !== $requestedItems->all()
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'Pelanggan, tanggal, dan barang tidak dapat diubah setelah penyewaan diproses atau memiliki pembayaran.',
                    ]);
                }
            }

            if ($rental->exists && $rental->returnRecord !== null && $status !== 'returned') {
                throw ValidationException::withMessages([
                    'status' => 'Penyewaan dengan catatan pengembalian harus berstatus dikembalikan.',
                ]);
            }

            $items = Item::whereIn('id', $requestedItems->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->count() !== $requestedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Sebagian barang sudah tidak tersedia. Pilih ulang barang.',
                ]);
            }

            $items->load(['rentals' => function (BelongsToMany $rentals) use ($startDate, $endDate, $rental): void {
                $rentals->whereIn('status', ['pending', 'approved', 'rented'])
                    ->whereDate('start_date', '<=', $endDate->format('Y-m-d'))
                    ->whereDate('end_date', '>=', $startDate->format('Y-m-d'));

                if ($rental->exists) {
                    $rentals->where('rentals.id', '!=', $rental->id);
                }

                $rentals->lockForUpdate();
            }]);

            $lineItems = [];
            $totalPrice = 0;

            foreach ($items as $item) {
                $quantity = $requestedItems[$item->id];

                if (
                    in_array($status, ['pending', 'approved', 'rented'], true)
                    && $quantity + $this->maximumReservedStock($item, $startDate, $endDate) > $item->stock
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok ' . $item->name . ' tidak mencukupi pada tanggal yang dipilih.',
                    ]);
                }

                $existingItem = $rental->exists
                    ? $rental->items->firstWhere('id', $item->id)
                    : null;

                $pricePerDay = $existingItem === null
                    ? (float) $item->daily_price
                    : (float) $existingItem->pivot->price_per_day;

                $subtotal = round($pricePerDay * $quantity * $rentalDays, 2);

                $lineItems[$item->id] = [
                    'qty' => $quantity,
                    'price_per_day' => $pricePerDay,
                    'subtotal' => $subtotal,
                ];

                $totalPrice += $subtotal;
            }

            if ($totalPrice > 9999999999.99) {
                throw ValidationException::withMessages([
                    'items' => 'Total penyewaan melebihi batas. Kurangi jumlah barang atau durasi.',
                ]);
            }

            $rental->fill([
                'user_id' => $userId,
                'code' => $rental->exists
                    ? $rental->code
                    : 'KMI-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8)),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'total_price' => $totalPrice,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ])->save();

            $rental->items()->sync($lineItems);

            return $rental;
        }, 3);
    }

    private function maximumReservedStock(Item $item, CarbonImmutable $startDate, CarbonImmutable $endDate): int
    {
        $events = [];

        foreach ($item->rentals as $reservation) {
            $start = max($startDate->format('Y-m-d'), $reservation->start_date->format('Y-m-d'));
            $end = min($endDate->format('Y-m-d'), $reservation->end_date->format('Y-m-d'));
            $afterEnd = CarbonImmutable::parse($end)->addDay()->format('Y-m-d');

            $events[$start] = ($events[$start] ?? 0) + (int) $reservation->pivot->qty;
            $events[$afterEnd] = ($events[$afterEnd] ?? 0) - (int) $reservation->pivot->qty;
        }

        ksort($events);

        $reserved = 0;
        $maximum = 0;

        foreach ($events as $change) {
            $reserved += $change;
            $maximum = max($maximum, $reserved);
        }

        return $maximum;
    }
}
<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveReturnRecordRequest;
use App\Models\Item;
use App\Models\Rental;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReturnRecordController extends Controller
{
    public function store(SaveReturnRecordRequest $request, Rental $rental): RedirectResponse
    {
        $data = $request->validated();
        $conditionPhoto = null;

        try {
            DB::transaction(function () use ($request, $data, $rental, &$conditionPhoto): void {
                $rental = Rental::with('items')->lockForUpdate()->findOrFail($rental->id);

                if ($rental->returnRecord()->exists()) {
                    throw ValidationException::withMessages(['rental' => 'Penyewaan ini sudah memiliki catatan pengembalian.']);
                }

                if ($rental->status !== 'rented') {
                    throw ValidationException::withMessages(['rental' => 'Pengembalian hanya dapat dicatat untuk barang yang sedang disewa.']);
                }

                $returnedAt = CarbonImmutable::parse($data['returned_at'], config('app.timezone'));
                $dueDate = CarbonImmutable::parse($rental->end_date->format('Y-m-d'));
                $returnedDate = $returnedAt->startOfDay();
                $lateDays = $returnedDate->isAfter($dueDate) ? (int) $dueDate->diffInDays($returnedDate) : 0;
                $dailyRentalPrice = $rental->items->sum(
                    fn (Item $item): float => (float) $item->pivot->price_per_day * (int) $item->pivot->qty,
                );
                $fineAmount = round($dailyRentalPrice * $lateDays, 2);

                if ($fineAmount > 9999999999.99) {
                    throw ValidationException::withMessages(['returned_at' => 'Total denda keterlambatan melebihi batas yang dapat dicatat.']);
                }

                if ($request->hasFile('condition_photo')) {
                    $conditionPhoto = Storage::disk('public')->putFile('returns', $request->file('condition_photo'));

                    if ($conditionPhoto === false) {
                        $conditionPhoto = null;

                        throw ValidationException::withMessages(['condition_photo' => 'Foto kondisi gagal disimpan. Silakan coba unggah kembali.']);
                    }
                }

                $rental->returnRecord()->create([
                    'returned_at' => $returnedAt,
                    'late_days' => $lateDays,
                    'fine_amount' => $fineAmount,
                    'damage_fee' => $data['damage_fee'],
                    'condition_notes' => $data['condition_notes'],
                    'condition_photo' => $conditionPhoto,
                    'checked_by' => $request->user()->id,
                ]);
                $rental->update(['status' => 'returned']);
            }, 3);
        } catch (Throwable $exception) {
            if ($conditionPhoto !== null) {
                Storage::disk('public')->delete($conditionPhoto);
            }

            throw $exception;
        }

        return redirect()->route('rentals.index')->with('success', 'Pengembalian barang berhasil dicatat.');
    }
}

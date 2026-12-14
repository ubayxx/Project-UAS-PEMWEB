<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePaymentRequest;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['superadmin', 'kasir', 'penyewa']), 403);
        $request->validate(['q' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:pending,verified,rejected']]);
        $canVerify = $request->user()->hasAnyRole(['superadmin', 'kasir']);
        $search = $request->string('q')->trim()->toString();
        $records = Payment::with(['rental.user', 'rental.items', 'verifier'])
            ->when(! $canVerify, fn (Builder $query): Builder => $query->whereHas('rental', fn (Builder $rentalQuery): Builder => $rentalQuery->where('user_id', $request->user()->id)))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereHas('rental', fn (Builder $rentalQuery): Builder => $rentalQuery->where('code', 'like', '%'.$search.'%')))
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->where('status', $request->string('status')->toString()))
            ->latest()->orderByDesc('id')->paginate(10)->withQueryString();

        return view('payments.index', [
            'records' => $records,
            'rentals' => Rental::with(['user', 'items', 'payment'])
                ->when(! $canVerify, fn (Builder $query): Builder => $query->where('user_id', $request->user()->id))
                ->whereIn('status', ['pending', 'approved', 'rented', 'returned'])->latest()->get(),
            'canVerifyPayments' => $canVerify,
            'methods' => $canVerify ? ['transfer_bank' => 'Transfer bank', 'qris' => 'QRIS', 'cash' => 'Tunai'] : ['transfer_bank' => 'Transfer bank', 'qris' => 'QRIS'],
            'statuses' => ['pending' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'],
        ]);
    }

    public function store(SavePaymentRequest $request): RedirectResponse
    {
        $this->savePayment($request);

        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil ditambahkan.');
    }

    public function update(SavePaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->savePayment($request, $payment);

        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['superadmin', 'kasir', 'penyewa']), 403);
        $proofImage = DB::transaction(function () use ($request, $payment): ?string {
            Rental::lockForUpdate()->findOrFail($payment->rental_id);
            $payment = Payment::with('rental')->lockForUpdate()->findOrFail($payment->id);
            $canVerify = $request->user()->hasAnyRole(['superadmin', 'kasir']);
            abort_unless($canVerify || $payment->rental->user_id === $request->user()->id, 403);

            if ($payment->status === 'verified') {
                throw ValidationException::withMessages(['payment' => 'Pembayaran terverifikasi tidak dapat dihapus.']);
            }

            $proofImage = $payment->proof_image;
            $payment->delete();

            return $proofImage;
        }, 3);

        if ($proofImage !== null) {
            Storage::disk('public')->delete($proofImage);
        }

        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil dihapus.');
    }

    private function savePayment(SavePaymentRequest $request, ?Payment $existingPayment = null): Payment
    {
        $data = $request->validated();
        $canVerify = $request->user()->hasAnyRole(['superadmin', 'kasir']);
        $newProof = null;
        $oldProof = null;

        try {
            $payment = DB::transaction(function () use ($request, $data, $existingPayment, $canVerify, &$newProof, &$oldProof): Payment {
                $rental = Rental::lockForUpdate()->findOrFail($data['rental_id']);
                $payment = $existingPayment === null ? new Payment : Payment::with('rental')->lockForUpdate()->findOrFail($existingPayment->id);
                abort_unless($canVerify || $rental->user_id === $request->user()->id, 403);

                if ($payment->exists) {
                    abort_unless($canVerify || ($payment->rental->user_id === $request->user()->id && $payment->status !== 'verified'), 403);

                    if ($payment->rental_id !== $rental->id) {
                        throw ValidationException::withMessages(['rental_id' => 'Rental pada pembayaran yang sudah dibuat tidak dapat diubah.']);
                    }
                } elseif ($rental->payment()->exists()) {
                    throw ValidationException::withMessages(['rental_id' => 'Rental ini sudah memiliki pembayaran. Edit pembayaran yang ada.']);
                }

                if (in_array($rental->status, ['cancelled', 'rejected'], true)) {
                    throw ValidationException::withMessages(['rental_id' => 'Rental yang dibatalkan atau ditolak tidak dapat dibayar.']);
                }

                $status = $canVerify ? $data['status'] : 'pending';
                $oldProof = $payment->proof_image;

                if ($request->hasFile('proof_image')) {
                    $newProof = Storage::disk('public')->putFile('payments', $request->file('proof_image'));

                    if ($newProof === false) {
                        $newProof = null;

                        throw ValidationException::withMessages(['proof_image' => 'Bukti pembayaran gagal disimpan. Silakan coba lagi.']);
                    }
                }

                $payment->fill([
                    'rental_id' => $rental->id,
                    'method' => $data['method'],
                    'amount' => $rental->total_price,
                    'proof_image' => $newProof ?? $oldProof,
                    'status' => $status,
                    'verified_by' => $status === 'pending' ? null : $request->user()->id,
                    'paid_at' => $status === 'verified' ? ($payment->paid_at ?? now()) : null,
                    'reject_reason' => $status === 'rejected' ? $data['reject_reason'] : null,
                ])->save();

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($newProof !== null) {
                Storage::disk('public')->delete($newProof);
            }

            throw $exception;
        }

        if ($newProof !== null && $oldProof !== null && $newProof !== $oldProof) {
            Storage::disk('public')->delete($oldProof);
        }

        return $payment;
    }
}

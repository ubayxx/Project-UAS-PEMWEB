<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->hasAnyRole(['superadmin', 'kasir', 'penyewa'])) {
            return false;
        }

        $payment = $this->route('payment');

        if (! $payment instanceof Payment || $user->hasAnyRole(['superadmin', 'kasir'])) {
            return true;
        }

        return $payment->rental->user_id === $user->id && $payment->status !== 'verified';
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $canVerify = $this->user()->hasAnyRole(['superadmin', 'kasir']);
        $payment = $this->route('payment');
        $rentalRule = Rule::unique('payments', 'rental_id');

        if ($payment instanceof Payment) {
            $rentalRule->ignore($payment->id);
        }

        return [
            'rental_id' => ['required', 'integer', 'exists:rentals,id', $rentalRule],
            'method' => ['required', Rule::in($canVerify ? ['transfer_bank', 'qris', 'cash'] : ['transfer_bank', 'qris'])],
            'proof_image' => [! $canVerify && (! $payment?->proof_image || $payment?->status === 'rejected') ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'status' => $canVerify ? ['required', Rule::in(['pending', 'verified', 'rejected'])] : ['prohibited'],
            'reject_reason' => $canVerify ? ['nullable', 'required_if:status,rejected', 'string', 'max:2000'] : ['prohibited'],
            'amount' => ['prohibited'],
            'verified_by' => ['prohibited'],
            'paid_at' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rental_id.unique' => 'Rental ini sudah memiliki pembayaran. Edit pembayaran yang ada.',
            'proof_image.required' => 'Unggah bukti pembayaran terlebih dahulu.',
            'reject_reason.required_if' => 'Isi alasan penolakan pembayaran.',
        ];
    }
}

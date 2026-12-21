<?php

namespace App\Http\Requests;

use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->hasAnyRole(['superadmin', 'staf_gudang', 'penyewa'])) {
            return false;
        }

        $rental = $this->route('rental');

        if (! $rental instanceof Rental || $user->hasAnyRole(['superadmin', 'staf_gudang'])) {
            return true;
        }

        return $rental->user_id === $user->id
            && $rental->status === 'pending'
            && ! $rental->payment()->exists();
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $canManage = $this->user()->hasAnyRole(['superadmin', 'staf_gudang']);
        $rental = $this->route('rental');
        $startRules = ['required', 'date_format:Y-m-d'];
        $allowedStatuses = $rental instanceof Rental
            ? ['pending', 'approved', 'rented', 'returned', 'cancelled', 'rejected']
            : ['pending'];

        if (! $rental instanceof Rental || $this->input('start_date') !== $rental->start_date->format('Y-m-d')) {
            $startRules[] = 'after_or_equal:today';
        }

        return [
            'user_id' => $canManage ? ['required', 'integer', 'exists:users,id'] : ['prohibited'],
            'start_date' => $startRules,
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => $canManage ? ['required', Rule::in($allowedStatuses)] : ['prohibited'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*' => ['required', 'array:item_id,qty'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'total_price' => ['prohibited'],
            'code' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai harus hari ini atau setelahnya.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'items.required' => 'Pilih minimal satu barang untuk disewa.',
            'items.*.item_id.distinct' => 'Barang yang sama cukup ditambahkan satu kali.',
            'items.*.qty.min' => 'Jumlah barang minimal satu.',
        ];
    }
}

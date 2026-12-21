<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveReturnRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['superadmin', 'staf_gudang']) ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'returned_at' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            'condition_notes' => ['required', 'string', 'max:5000'],
            'condition_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'damage_fee' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'returned_at.before_or_equal' => 'Waktu pengembalian tidak boleh lebih dari sekarang.',
            'condition_notes.required' => 'Catatan kondisi barang wajib diisi.',
            'condition_photo.image' => 'Foto kondisi harus berupa gambar.',
            'condition_photo.mimes' => 'Foto kondisi harus berformat JPG, PNG, atau WebP.',
            'condition_photo.max' => 'Ukuran foto kondisi maksimal 3 MB.',
            'damage_fee.decimal' => 'Biaya kerusakan maksimal memiliki dua angka desimal.',
        ];
    }
}

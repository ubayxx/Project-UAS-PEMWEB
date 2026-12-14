<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('staf_gudang') ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:255'],
            'daily_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'condition' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stock.min' => 'Stok tidak boleh kurang dari nol.',
            'daily_price.min' => 'Harga sewa tidak boleh kurang dari nol.',
            'image.image' => 'Foto harus berupa gambar.',
            'image.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran foto maksimal 4 MB.',
        ];
    }
}

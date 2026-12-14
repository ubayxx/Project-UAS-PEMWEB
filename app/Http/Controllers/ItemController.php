<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveItemRequest;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('manage.index', [
            'resource' => 'items',
            'title' => 'Kelola barang',
            'description' => 'Perbarui stok, harga sewa, kondisi, dan foto perlengkapan.',
            'records' => Item::with('category')
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', '%'.$search.'%')
                            ->orWhere('brand', 'like', '%'.$search.'%');
                    });
                })
                ->latest('id')->paginate(10)->withQueryString(),
            'columns' => ['image' => 'Foto', 'name' => 'Barang', 'category.name' => 'Kategori', 'brand' => 'Merek', 'daily_price' => 'Harga / hari', 'stock' => 'Stok total', 'condition' => 'Kondisi'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama barang', 'type' => 'text', 'required' => true],
                ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'required' => true, 'options' => Category::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'brand', 'label' => 'Merek', 'type' => 'text', 'required' => true],
                ['name' => 'daily_price', 'label' => 'Harga sewa per hari (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
                ['name' => 'stock', 'label' => 'Stok total', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => 1],
                ['name' => 'condition', 'label' => 'Kondisi', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                ['name' => 'image', 'label' => 'Foto barang', 'type' => 'file', 'accept' => 'image/jpeg,image/png,image/webp', 'help' => 'JPG, PNG, atau WebP, maksimal 4 MB. Kosongkan untuk mempertahankan foto saat ini.'],
            ],
        ]);
    }

    public function store(SaveItemRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $data['description'] = $data['description'] ?? '';
        $data['image'] = $request->hasFile('image') ? Storage::disk('public')->putFile('items', $request->file('image')) : '';

        if ($data['image'] === false) {
            throw ValidationException::withMessages(['image' => 'Foto gagal disimpan. Silakan unggah kembali.']);
        }

        try {
            Item::create($data);
        } catch (\Throwable $exception) {
            if ($data['image'] !== '') {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }

        return to_route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(SaveItemRequest $request, Item $item): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $data['description'] = $data['description'] ?? '';
        $previousImage = $item->image;

        if ($request->hasFile('image')) {
            $data['image'] = Storage::disk('public')->putFile('items', $request->file('image'));

            if ($data['image'] === false) {
                throw ValidationException::withMessages(['image' => 'Foto gagal disimpan. Silakan unggah kembali.']);
            }
        }

        try {
            DB::transaction(function () use ($data, $item): void {
                $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

                if ((int) $data['stock'] < $this->reservedStock($lockedItem)) {
                    throw ValidationException::withMessages(['stock' => 'Stok tidak boleh kurang dari jumlah barang yang sudah dipesan pada tanggal yang sama.']);
                }

                $lockedItem->update($data);
            });
        } catch (\Throwable $exception) {
            if (isset($data['image'])) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }

        if (isset($data['image']) && $previousImage !== '') {
            Storage::disk('public')->delete($previousImage);
        }

        return to_route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->rentals()->exists()) {
            return back()->with('error', 'Barang masih tercatat dalam penyewaan dan tidak dapat dihapus.');
        }

        $image = $item->image;
        $item->delete();

        if ($image !== '') {
            Storage::disk('public')->delete($image);
        }

        return to_route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    private function reservedStock(Item $item): int
    {
        $events = [];

        foreach ($item->rentals()->whereIn('status', ['pending', 'approved', 'rented'])->get() as $rental) {
            $start = $rental->start_date->toDateString();
            $end = $rental->end_date->copy()->addDay()->toDateString();
            $events[$start] = ($events[$start] ?? 0) + $rental->pivot->qty;
            $events[$end] = ($events[$end] ?? 0) - $rental->pivot->qty;
        }

        ksort($events);
        $reserved = 0;
        $maximumReserved = 0;

        foreach ($events as $quantity) {
            $reserved += $quantity;
            $maximumReserved = max($maximumReserved, $reserved);
        }

        return $maximumReserved;
    }
}

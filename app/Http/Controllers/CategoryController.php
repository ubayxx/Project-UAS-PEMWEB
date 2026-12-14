<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('manage.index', [
            'resource' => 'categories',
            'title' => 'Kelola kategori',
            'description' => 'Kelompokkan perlengkapan agar lebih mudah ditemukan penyewa.',
            'records' => Category::withCount('items')
                ->when($search !== '', fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%'))
                ->orderBy('name')->paginate(10)->withQueryString(),
            'columns' => ['name' => 'Kategori', 'slug' => 'Slug', 'description' => 'Deskripsi', 'items_count' => 'Jumlah barang'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'help' => 'Kosongkan untuk membuat slug dari nama kategori.'],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                ['name' => 'icon', 'label' => 'Ikon', 'type' => 'select', 'options' => ['tent' => 'Tenda', 'moon' => 'Tidur', 'flame' => 'Masak', 'backpack' => 'Tas', 'compass' => 'Navigasi']],
            ],
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        Category::create($this->categoryData($request));

        return to_route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($this->categoryData($request));

        return to_route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'Kategori masih memiliki barang. Pindahkan barang sebelum menghapus kategori.');
        }

        $category->delete();

        return to_route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * @return array{name: string, slug: string, description: string, icon: string}
     */
    private function categoryData(SaveCategoryRequest $request): array
    {
        return [
            'name' => $request->validated('name'),
            'slug' => $request->validated('slug'),
            'description' => $request->validated('description') ?? '',
            'icon' => $request->validated('icon') ?? 'tent',
        ];
    }
}

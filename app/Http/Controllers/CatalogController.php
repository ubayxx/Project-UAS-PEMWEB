<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(): View
    {
        return view('welcome', [
            'categories' => Category::withCount('items')->orderBy('id')->take(5)->get(),
            'popularItems' => Item::with('category')->withAvailability()->withCount('rentals')
                ->orderByDesc('rentals_count')->orderBy('id')->take(4)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);

        $items = Item::with('category')->withAvailability()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('brand', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category'] ?? null, function (Builder $query, string $slug): void {
                $query->whereHas('category', fn (Builder $category): Builder => $category->where('slug', $slug));
            })
            ->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();

        return view('catalog.index', [
            'items' => $items,
            'categories' => Category::withCount('items')->orderBy('name')->get(),
        ]);
    }

    public function show(Item $item): View
    {
        $item->load('category');
        $item->loadSum(['rentals as reserved_quantity' => function (Builder $query): void {
            $query->whereIn('status', ['pending', 'approved', 'rented'])
                ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today());
        }], 'rental_items.qty');

        return view('catalog.show', compact('item'));
    }
}

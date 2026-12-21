<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemReviewController extends Controller
{
    public function create(Request $request, Rental $rental, Item $item): View
    {
        $this->authorizeReview($request->user(), $rental, $item);
        abort_if($rental->reviews()->where('item_id', $item->id)->exists(), 404);

        return view('reviews.create', compact('rental', 'item'));
    }

    public function store(Request $request, Rental $rental, Item $item): RedirectResponse
    {
        $this->authorizeReview($request->user(), $rental, $item);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $rental, $item, $validated): void {
            $lockedRental = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            $this->authorizeReview($request->user(), $lockedRental, $item);

            if ($lockedRental->reviews()->where('item_id', $item->id)->exists()) {
                throw ValidationException::withMessages([
                    'rating' => 'Kamu sudah memberi ulasan untuk barang ini pada penyewaan tersebut.',
                ]);
            }

            $lockedRental->reviews()->create([
                'item_id' => $item->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        });

        return redirect()->route('catalog.show', $item)->with('success', 'Terima kasih, ulasanmu berhasil dikirim.');
    }

    private function authorizeReview(User $user, Rental $rental, Item $item): void
    {
        abort_unless(
            $user->hasRole('penyewa')
                && $rental->user_id === $user->id
                && $rental->status === 'returned'
                && $rental->items()->whereKey($item->id)->exists(),
            403,
        );
    }
}

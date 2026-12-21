<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Item extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'brand', 'daily_price', 'stock', 'condition', 'image', 'description'];

    protected function casts(): array
    {
        return ['daily_price' => 'decimal:2', 'stock' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rentals(): BelongsToMany
    {
        return $this->belongsToMany(Rental::class, 'rental_items')
            ->withPivot(['qty', 'price_per_day', 'subtotal'])
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ItemReview::class);
    }

    #[Scope]
    protected function withAvailability(Builder $query): Builder
    {
        return $query->withSum(['rentals as reserved_quantity' => function (Builder $rentals): void {
            $rentals->whereIn('status', ['pending', 'approved', 'rented'])
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today());
        }], 'rental_items.qty');
    }

    protected function availableStock(): Attribute
    {
        return Attribute::get(fn (): int => max(0, $this->stock - (int) ($this->reserved_quantity ?? 0)));
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->image && Storage::disk('public')->exists($this->image)) {
                return Storage::disk('public')->url($this->image);
            }

            $productPhoto = 'images/products/'.Str::slug($this->name).'.jpg';

            if (is_file(public_path($productPhoto))) {
                return asset($productPhoto);
            }

            $categorySlug = $this->relationLoaded('category') ? $this->category?->slug : null;
            $photo = match ($categorySlug) {
                'tenda' => 'gear-tent',
                'tidur' => 'gear-sleep',
                'masak' => 'gear-cook',
                'carrier-tas' => 'gear-pack',
                'penerangan-navigasi' => 'gear-light',
                default => 'item-placeholder',
            };

            return asset('images/'.$photo.'.jpg');
        });
    }
}

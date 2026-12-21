<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ReturnRecord extends Model
{
    use HasFactory;

    protected $fillable = ['rental_id', 'returned_at', 'late_days', 'fine_amount', 'damage_fee', 'condition_notes', 'condition_photo', 'checked_by'];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'late_days' => 'integer',
            'fine_amount' => 'decimal:2',
            'damage_fee' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    protected function conditionPhotoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->condition_photo && Storage::disk('public')->exists($this->condition_photo)) {
                return Storage::disk('public')->url($this->condition_photo);
            }

            return null;
        });
    }
}

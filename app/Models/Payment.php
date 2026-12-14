<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['rental_id', 'method', 'amount', 'proof_image', 'status', 'verified_by', 'paid_at', 'reject_reason'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    protected function proofUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->proof_image && Storage::disk('public')->exists($this->proof_image)) {
                return Storage::disk('public')->url($this->proof_image);
            }

            return null;
        });
    }
}

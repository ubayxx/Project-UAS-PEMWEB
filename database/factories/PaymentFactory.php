<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'method' => 'transfer_bank',
            'amount' => 150000,
            'proof_image' => null,
            'status' => 'pending',
            'verified_by' => null,
            'paid_at' => null,
            'reject_reason' => null,
        ];
    }
}

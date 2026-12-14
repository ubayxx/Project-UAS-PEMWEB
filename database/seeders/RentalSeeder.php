<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\ReturnRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class RentalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = User::role('penyewa')->orderBy('id')->get();
        $items = Item::orderBy('id')->get();
        $cashier = User::where('username', 'kasir')->firstOrFail();
        $warehouseStaff = User::where('username', 'gudang')->firstOrFail();

        $rentals = [
            ['status' => 'pending', 'start' => 7, 'end' => 9],
            ['status' => 'approved', 'start' => 8, 'end' => 10],
            ['status' => 'rented', 'start' => -1, 'end' => 2],
            ['status' => 'returned', 'start' => -12, 'end' => -9],
            ['status' => 'cancelled', 'start' => 14, 'end' => 15],
            ['status' => 'rejected', 'start' => 16, 'end' => 18],
            ['status' => 'pending', 'start' => 20, 'end' => 22],
            ['status' => 'approved', 'start' => 18, 'end' => 20],
            ['status' => 'returned', 'start' => -20, 'end' => -17],
            ['status' => 'rented', 'start' => -1, 'end' => 2],
        ];

        foreach ($rentals as $index => $rentalData) {
            $startDate = CarbonImmutable::today()->addDays($rentalData['start']);
            $endDate = CarbonImmutable::today()->addDays($rentalData['end']);
            $rentalDays = $startDate->diffInDays($endDate) + 1;
            $firstItem = $items[$index * 2];
            $secondItem = $items[$index * 2 + 1];
            $firstQuantity = $index % 3 === 0 ? 2 : 1;
            $secondQuantity = 1;
            $firstSubtotal = (float) $firstItem->daily_price * $rentalDays * $firstQuantity;
            $secondSubtotal = (float) $secondItem->daily_price * $rentalDays * $secondQuantity;
            $totalPrice = $firstSubtotal + $secondSubtotal;

            $rental = Rental::updateOrCreate(
                ['code' => sprintf('KMI-%s-%03d', now()->format('Y'), $index + 1)],
                [
                    'user_id' => $customers[$index % $customers->count()]->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'total_price' => $totalPrice,
                    'status' => $rentalData['status'],
                    'notes' => 'Data contoh rental untuk demonstrasi aplikasi.',
                ],
            );

            $rental->items()->sync([
                $firstItem->id => ['qty' => $firstQuantity, 'price_per_day' => $firstItem->daily_price, 'subtotal' => $firstSubtotal],
                $secondItem->id => ['qty' => $secondQuantity, 'price_per_day' => $secondItem->daily_price, 'subtotal' => $secondSubtotal],
            ]);

            $paymentStatus = match ($rentalData['status']) {
                'pending' => 'pending',
                'cancelled', 'rejected' => 'rejected',
                default => 'verified',
            };

            Payment::updateOrCreate(
                ['rental_id' => $rental->id],
                [
                    'method' => $index % 2 === 0 ? 'transfer_bank' : 'qris',
                    'amount' => $totalPrice,
                    'proof_image' => 'payments/demo-proof-'.$index.'.jpg',
                    'status' => $paymentStatus,
                    'verified_by' => $paymentStatus === 'pending' ? null : $cashier->id,
                    'paid_at' => $paymentStatus === 'pending' ? null : now()->subDays($index + 1),
                    'reject_reason' => $paymentStatus === 'rejected' ? 'Contoh bukti pembayaran tidak sesuai.' : null,
                ],
            );

            if ($rentalData['status'] === 'returned') {
                $returnedAt = $endDate->addDay()->setTime(14, 0);

                ReturnRecord::updateOrCreate(
                    ['rental_id' => $rental->id],
                    [
                        'returned_at' => $returnedAt,
                        'late_days' => 1,
                        'fine_amount' => ($firstItem->daily_price * $firstQuantity) + ($secondItem->daily_price * $secondQuantity),
                        'damage_fee' => $index === 3 ? 15000 : 0,
                        'condition_notes' => 'Barang dikembalikan dan diperiksa dalam keadaan baik.',
                        'condition_photo' => null,
                        'checked_by' => $warehouseStaff->id,
                    ],
                );
            }
        }
    }
}

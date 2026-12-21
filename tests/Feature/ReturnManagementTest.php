<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Rental;
use App\Models\ReturnRecord;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReturnManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_staff_can_record_a_return_with_calculated_late_fine_and_condition_photo(): void
    {
        $this->travelTo('2026-12-24 14:30:00');
        Storage::fake('public');
        $staff = $this->userWithRole('staf_gudang');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['daily_price' => 25000]);
        $rental = Rental::factory()->for($renter)->create([
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'status' => 'rented',
        ]);
        $rental->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 150000]);
        $this->actingAs($staff)->get(route('rentals.index'))
            ->assertOk()
            ->assertSee('Catat pengembalian')
            ->assertSee(route('rentals.returns.store', $rental), false);

        $payload = [
            'returned_at' => '2026-12-24T14:30',
            'condition_notes' => 'Tenda kembali dalam kondisi baik.',
            'condition_photo' => $this->imageUpload('kondisi.png'),
            'damage_fee' => 15000,
        ];
        $this->post(route('rentals.returns.store', $rental), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('rentals.index'));

        $return = ReturnRecord::sole();
        $this->assertSame(2, $return->late_days);
        $this->assertSame('100000.00', $return->fine_amount);
        $this->assertSame('15000.00', $return->damage_fee);
        $this->assertSame($staff->id, $return->checked_by);
        $this->assertSame('returned', $rental->refresh()->status);
        Storage::disk('public')->assertExists($return->condition_photo);
        unset($payload['condition_photo']);
        $this->post(route('rentals.returns.store', $rental), $payload)->assertSessionHasErrors('rental');
        $this->assertDatabaseCount('return_records', 1);

        $this->actingAs($renter)->get(route('rentals.index'))
            ->assertOk()
            ->assertSee('Catatan pengembalian')
            ->assertSee('Rp100.000')
            ->assertSee('Tenda kembali dalam kondisi baik.');
    }

    public function test_return_on_due_date_does_not_create_a_late_fine(): void
    {
        $this->travelTo('2026-12-24 14:30:00');
        $staff = $this->userWithRole('staf_gudang');
        $rental = $this->rentedRental();

        $this->actingAs($staff)->post(route('rentals.returns.store', $rental), [
            'returned_at' => '2026-12-22T11:00',
            'condition_notes' => 'Dikembalikan tepat waktu.',
            'damage_fee' => 0,
        ])->assertSessionHasNoErrors();

        $return = ReturnRecord::sole();
        $this->assertSame(0, $return->late_days);
        $this->assertSame('0.00', $return->fine_amount);
        $this->assertSame('returned', $rental->refresh()->status);
    }

    public function test_only_warehouse_staff_can_record_returns_and_only_for_rentals_currently_out(): void
    {
        $this->travelTo('2026-12-24 14:30:00');
        $cashier = $this->userWithRole('kasir');
        $staff = $this->userWithRole('staf_gudang');
        $rentedRental = $this->rentedRental();
        $payload = [
            'returned_at' => '2026-12-24T14:30',
            'condition_notes' => 'Barang kembali.',
            'damage_fee' => 0,
        ];

        $this->actingAs($cashier)->post(route('rentals.returns.store', $rentedRental), $payload)->assertForbidden();

        $approvedRental = Rental::factory()->create(['status' => 'approved']);
        $this->actingAs($staff)->post(route('rentals.returns.store', $approvedRental), $payload)
            ->assertSessionHasErrors('rental');

        $this->assertDatabaseCount('return_records', 0);
        $this->assertSame('approved', $approvedRental->refresh()->status);
    }

    public function test_rental_status_cannot_be_marked_returned_without_a_return_record(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $staff = $this->userWithRole('staf_gudang');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $rental = Rental::factory()->for($renter)->create([
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'status' => 'rented',
        ]);
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 75000]);

        $this->actingAs($staff)->put(route('rentals.update', $rental), [
            'user_id' => $renter->id,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'status' => 'returned',
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertSessionHasErrors('status');

        $this->assertSame('rented', $rental->refresh()->status);
        $this->assertDatabaseCount('return_records', 0);
    }

    private function rentedRental(): Rental
    {
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['daily_price' => 25000]);
        $rental = Rental::factory()->for($renter)->create([
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'status' => 'rented',
        ]);
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 75000]);

        return $rental;
    }

    private function imageUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xQAAAAASUVORK5CYII='));
    }

    private function userWithRole(string $role): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}

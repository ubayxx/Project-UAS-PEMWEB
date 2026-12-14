<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RentalPaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_before_accessing_rentals_or_payments(): void
    {
        $this->get(route('rentals.index'))->assertRedirect(route('login'));
        $this->get(route('payments.index'))->assertRedirect(route('login'));
        $this->post(route('rentals.store'), [])->assertRedirect(route('login'));
        $this->post(route('payments.store'), [])->assertRedirect(route('login'));
        $this->assertDatabaseCount('rentals', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_renter_can_create_update_and_delete_an_unpaid_rental_with_server_pricing(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['daily_price' => 25000, 'stock' => 5]);
        $payload = $this->rentalPayload($item);

        $this->actingAs($renter)->post(route('rentals.store'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('rentals.index'));

        $rental = Rental::sole();
        $this->assertSame($renter->id, $rental->user_id);
        $this->assertSame('150000.00', $rental->total_price);
        $this->assertSame('pending', $rental->status);
        $this->assertDatabaseHas('rental_items', ['rental_id' => $rental->id, 'item_id' => $item->id, 'qty' => 2, 'subtotal' => 150000]);

        $payload['items'][0]['qty'] = 1;
        $payload['notes'] = 'Ambil pagi';
        $this->put(route('rentals.update', $rental), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('rentals.index'));
        $this->assertSame('75000.00', $rental->refresh()->total_price);
        $this->assertSame('Ambil pagi', $rental->notes);

        $this->delete(route('rentals.destroy', $rental))->assertRedirect(route('rentals.index'));
        $this->assertModelMissing($rental);
        $this->assertDatabaseCount('rental_items', 0);
    }

    public function test_rental_price_counts_same_day_as_one_day_and_keeps_snapshot_when_price_changes(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['daily_price' => 25000, 'stock' => 5]);
        $payload = $this->rentalPayload($item);
        $payload['end_date'] = '2026-12-20';
        $this->actingAs($renter)->post(route('rentals.store'), $payload)->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $this->assertSame('50000.00', $rental->total_price);

        $item->update(['daily_price' => 80000]);
        $this->put(route('rentals.update', $rental), $payload)->assertSessionHasNoErrors();
        $this->assertSame('50000.00', $rental->refresh()->total_price);
        $this->assertDatabaseHas('rental_items', ['rental_id' => $rental->id, 'price_per_day' => 25000]);
    }

    public function test_stock_rejects_overlapping_reservations_without_creating_a_rental(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['stock' => 3]);
        $existing = Rental::factory()->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21', 'status' => 'approved']);
        $existing->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 100000]);

        $this->actingAs($renter)->post(route('rentals.store'), $this->rentalPayload($item))
            ->assertSessionHasErrors(['items' => 'Stok '.$item->name.' tidak mencukupi pada tanggal yang dipilih.']);
        $this->assertDatabaseCount('rentals', 1);
        $this->assertDatabaseCount('rental_items', 1);
    }

    public function test_stock_uses_peak_concurrent_quantity_instead_of_summing_disjoint_bookings(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['stock' => 4]);
        $first = Rental::factory()->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-20']);
        $second = Rental::factory()->create(['start_date' => '2026-12-22', 'end_date' => '2026-12-22']);
        $first->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 50000]);
        $second->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 50000]);

        $this->actingAs($renter)->post(route('rentals.store'), $this->rentalPayload($item))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('rentals', 3);
    }

    public function test_duplicate_items_invalid_dates_and_client_prices_are_rejected(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $payload = $this->rentalPayload($item);
        $payload['items'][] = $payload['items'][0];
        $payload['end_date'] = '2026-12-19';
        $payload['total_price'] = 1;
        $payload['user_id'] = $renter->id;
        $payload['status'] = 'approved';

        $this->actingAs($renter)->post(route('rentals.store'), $payload)
            ->assertSessionHasErrors(['items.0.item_id', 'end_date', 'total_price', 'user_id', 'status']);
        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_renter_cannot_modify_or_delete_another_customers_rental(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->create(['notes' => 'Tetap']);
        $item = Item::factory()->create();
        $this->actingAs($renter)->put(route('rentals.update', $rental), $this->rentalPayload($item))->assertForbidden();
        $this->delete(route('rentals.destroy', $rental))->assertForbidden();
        $this->assertSame('Tetap', $rental->refresh()->notes);
    }

    public function test_cashier_can_view_but_cannot_write_rentals(): void
    {
        $cashier = $this->userWithRole('kasir');
        $rental = Rental::factory()->create();
        $this->actingAs($cashier)->post(route('rentals.store'), [])->assertForbidden();
        $this->put(route('rentals.update', $rental), [])->assertForbidden();
        $this->delete(route('rentals.destroy', $rental))->assertForbidden();
        $this->assertModelExists($rental);
    }

    public function test_paid_rental_cannot_change_dates_or_items_and_cannot_be_deleted(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $staff = $this->userWithRole('staf_gudang');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['stock' => 5, 'daily_price' => 25000]);
        $rental = Rental::factory()->for($renter)->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-22']);
        $rental->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 150000]);
        Payment::factory()->for($rental)->create();
        $payload = $this->rentalPayload($item) + ['user_id' => $renter->id, 'status' => 'pending'];
        $payload['end_date'] = '2026-12-23';

        $this->actingAs($staff)->put(route('rentals.update', $rental), $payload)->assertSessionHasErrors('items');
        $this->delete(route('rentals.destroy', $rental))->assertSessionHasErrors('rental');
        $this->assertSame('2026-12-22', $rental->refresh()->end_date->format('Y-m-d'));
        $this->assertModelExists($rental);
    }

    public function test_staff_can_approve_a_rental_but_cannot_skip_to_returned(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $staff = $this->userWithRole('staf_gudang');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['stock' => 4]);
        $rental = Rental::factory()->for($renter)->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-22']);
        $rental->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 150000]);
        $payload = $this->rentalPayload($item) + ['user_id' => $renter->id, 'status' => 'approved'];

        $this->actingAs($staff)->put(route('rentals.update', $rental), $payload)->assertSessionHasNoErrors();
        $this->assertSame('approved', $rental->refresh()->status);
        $payload['status'] = 'returned';
        $this->put(route('rentals.update', $rental), $payload)->assertSessionHasErrors('status');
        $this->assertSame('approved', $rental->refresh()->status);
    }

    public function test_renter_can_upload_replace_and_delete_an_unverified_payment_proof(): void
    {
        Storage::fake('public');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create(['total_price' => 175000]);
        $payload = ['rental_id' => $rental->id, 'method' => 'qris', 'proof_image' => $this->imageUpload('bukti.jpg')];
        $this->actingAs($renter)->post(route('payments.store'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('payments.index'));
        $payment = Payment::sole();
        $firstProof = $payment->proof_image;
        Storage::disk('public')->assertExists($firstProof);
        $this->assertSame('175000.00', $payment->amount);
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->verified_by);

        $payload['proof_image'] = $this->imageUpload('baru.png');
        $payload['method'] = 'transfer_bank';
        $this->put(route('payments.update', $payment), $payload)->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame('transfer_bank', $payment->method);
        $this->assertNotSame($firstProof, $payment->proof_image);
        Storage::disk('public')->assertMissing($firstProof);
        Storage::disk('public')->assertExists($payment->proof_image);

        $this->delete(route('payments.destroy', $payment))->assertRedirect(route('payments.index'));
        $this->assertModelMissing($payment);
        Storage::disk('public')->assertMissing($payment->proof_image);
    }

    public function test_renter_cannot_submit_a_payment_for_another_customers_rental(): void
    {
        Storage::fake('public');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->create();
        $this->actingAs($renter)->post(route('payments.store'), [
            'rental_id' => $rental->id, 'method' => 'qris', 'proof_image' => $this->imageUpload('bukti.jpg'),
        ])->assertForbidden();
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_renter_cannot_modify_or_delete_another_customers_payment(): void
    {
        $renter = $this->userWithRole('penyewa');
        $payment = Payment::factory()->create();
        $this->actingAs($renter)->put(route('payments.update', $payment), [])->assertForbidden();
        $this->delete(route('payments.destroy', $payment))->assertForbidden();
        $this->assertModelExists($payment);
    }

    public function test_renter_cannot_forge_payment_verification_or_amount(): void
    {
        Storage::fake('public');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create();
        $this->actingAs($renter)->post(route('payments.store'), [
            'rental_id' => $rental->id, 'method' => 'qris', 'proof_image' => $this->imageUpload('bukti.jpg'),
            'status' => 'verified', 'amount' => 1, 'verified_by' => $renter->id, 'paid_at' => '2026-12-14',
        ])->assertSessionHasErrors(['status', 'amount', 'verified_by', 'paid_at']);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_cashier_can_verify_payment_and_verified_payment_cannot_be_deleted(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $cashier = $this->userWithRole('kasir');
        $payment = Payment::factory()->create();
        $this->actingAs($cashier)->put(route('payments.update', $payment), [
            'rental_id' => $payment->rental_id, 'method' => 'cash', 'status' => 'verified',
        ])->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame('verified', $payment->status);
        $this->assertSame($cashier->id, $payment->verified_by);
        $this->assertSame('2026-12-14 10:00:00', $payment->paid_at->format('Y-m-d H:i:s'));
        $this->delete(route('payments.destroy', $payment))->assertSessionHasErrors('payment');
        $this->assertModelExists($payment);
    }

    public function test_rejection_requires_a_reason_and_renter_resubmission_clears_verification(): void
    {
        Storage::fake('public');
        $cashier = $this->userWithRole('kasir');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create();
        $payment = Payment::factory()->for($rental)->create();
        $payload = ['rental_id' => $rental->id, 'method' => 'qris', 'status' => 'rejected'];
        $this->actingAs($cashier)->put(route('payments.update', $payment), $payload)
            ->assertSessionHasErrors(['reject_reason' => 'Isi alasan penolakan pembayaran.']);
        $this->assertSame('pending', $payment->refresh()->status);

        $payload['reject_reason'] = 'Foto kurang jelas';
        $this->put(route('payments.update', $payment), $payload)->assertSessionHasNoErrors();
        $this->assertSame('rejected', $payment->refresh()->status);
        $this->assertSame($cashier->id, $payment->verified_by);

        $this->actingAs($renter)->put(route('payments.update', $payment), [
            'rental_id' => $rental->id, 'method' => 'qris', 'proof_image' => $this->imageUpload('bukti-baru.jpg'),
        ])->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->verified_by);
        $this->assertNull($payment->reject_reason);
        Storage::disk('public')->assertExists($payment->proof_image);
    }

    public function test_renter_cannot_change_verified_payment(): void
    {
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create();
        $payment = Payment::factory()->for($rental)->create(['status' => 'verified']);
        $this->actingAs($renter)->put(route('payments.update', $payment), [])->assertForbidden();
        $this->delete(route('payments.destroy', $payment))->assertSessionHasErrors('payment');
        $this->assertSame('verified', $payment->refresh()->status);
    }

    public function test_duplicate_payment_and_unsafe_proof_are_rejected(): void
    {
        Storage::fake('public');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create();
        Payment::factory()->for($rental)->create();
        $this->actingAs($renter)->post(route('payments.store'), [
            'rental_id' => $rental->id, 'method' => 'qris', 'proof_image' => UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors(['rental_id' => 'Rental ini sudah memiliki pembayaran. Edit pembayaran yang ada.', 'proof_image']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_payment_cannot_be_reassigned_to_a_different_rental(): void
    {
        $cashier = $this->userWithRole('kasir');
        $payment = Payment::factory()->create();
        $otherRental = Rental::factory()->create();
        $this->actingAs($cashier)->put(route('payments.update', $payment), [
            'rental_id' => $otherRental->id, 'method' => 'qris', 'status' => 'pending',
        ])->assertSessionHasErrors('rental_id');
        $this->assertNotSame($otherRental->id, $payment->refresh()->rental_id);
    }

    public function test_warehouse_staff_cannot_access_payment_endpoints(): void
    {
        $staff = $this->userWithRole('staf_gudang');
        $payment = Payment::factory()->create();
        $this->actingAs($staff)->get(route('payments.index'))->assertForbidden();
        $this->post(route('payments.store'), [])->assertForbidden();
        $this->put(route('payments.update', $payment), [])->assertForbidden();
        $this->delete(route('payments.destroy', $payment))->assertForbidden();
        $this->assertModelExists($payment);
    }

    /** @return array<string, array{string}> */
    public static function unpayableStatuses(): array
    {
        return ['cancelled rental' => ['cancelled'], 'rejected rental' => ['rejected']];
    }

    #[DataProvider('unpayableStatuses')]
    public function test_cancelled_or_rejected_rentals_cannot_receive_a_payment(string $status): void
    {
        $cashier = $this->userWithRole('kasir');
        $rental = Rental::factory()->create(['status' => $status]);
        $this->actingAs($cashier)->post(route('payments.store'), [
            'rental_id' => $rental->id, 'method' => 'cash', 'status' => 'verified',
        ])->assertSessionHasErrors('rental_id');
        $this->assertDatabaseCount('payments', 0);
    }

    /** @return array<string, array{string}> */
    public static function rentalReaderRoles(): array
    {
        return ['admin' => ['superadmin'], 'cashier' => ['kasir'], 'warehouse' => ['staf_gudang'], 'renter' => ['penyewa']];
    }

    #[DataProvider('rentalReaderRoles')]
    public function test_rental_page_renders_populated_records_and_role_appropriate_modal_forms(string $role): void
    {
        $actor = $this->userWithRole($role);
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create(['name' => 'Tenda detail <script>alert(1)</script>']);
        $rental = Rental::factory()->for($actor)->create(['code' => 'KMI-BUKTI-001']);
        $rental->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 150000]);
        $otherRental = Rental::factory()->for($renter)->create(['code' => 'KMI-RAHASIA-002']);

        $response = $this->actingAs($actor)->get(route('rentals.index'));
        $response->assertOk()->assertViewIs('rentals.index')->assertSee('KMI-BUKTI-001')
            ->assertSee('Tenda detail &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('Tenda detail <script>alert(1)</script>', false);

        if ($role === 'penyewa') {
            $response->assertDontSee($otherRental->code)->assertViewHas('records', fn ($records): bool => $records->total() === 1);
        } else {
            $response->assertSee($otherRental->code)->assertViewHas('records', fn ($records): bool => $records->total() === 2);
        }

        if ($role === 'kasir') {
            $response->assertDontSee('value="create"', false)->assertDontSee('value="edit-'.$rental->id.'"', false);
        } else {
            $response->assertSee('value="create"', false)->assertSee('value="edit-'.$rental->id.'"', false)
                ->assertSee(route('rentals.update', $rental), false);
        }
    }

    /** @return array<string, array{string}> */
    public static function paymentReaderRoles(): array
    {
        return ['admin' => ['superadmin'], 'cashier' => ['kasir'], 'renter' => ['penyewa']];
    }

    #[DataProvider('paymentReaderRoles')]
    public function test_payment_page_renders_populated_records_and_scopes_private_data(string $role): void
    {
        Storage::fake('public');
        $actor = $this->userWithRole($role);
        $rental = Rental::factory()->for($actor)->create(['code' => 'KMI-BAYAR-001']);
        $payment = Payment::factory()->for($rental)->create(['proof_image' => 'payments/missing-demo.jpg']);
        $otherPayment = Payment::factory()->create();

        $response = $this->actingAs($actor)->get(route('payments.index'));
        $response->assertOk()->assertViewIs('payments.index')->assertSee($rental->code)
            ->assertSee('value="edit-'.$payment->id.'"', false)->assertSee(route('payments.update', $payment), false)
            ->assertSee('Bukti pembayaran belum tersedia.')->assertDontSee('/storage/payments/missing-demo.jpg', false);

        if ($role === 'penyewa') {
            $response->assertDontSee($otherPayment->rental->code)->assertViewHas('records', fn ($records): bool => $records->total() === 1);
        } else {
            $response->assertSee($otherPayment->rental->code)->assertViewHas('records', fn ($records): bool => $records->total() === 2);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejected_payment_requires_fresh_proof_on_resubmission(): void
    {
        Storage::fake('public');
        $renter = $this->userWithRole('penyewa');
        $rental = Rental::factory()->for($renter)->create();
        $payment = Payment::factory()->for($rental)->create(['status' => 'rejected', 'proof_image' => 'payments/old.jpg', 'reject_reason' => 'Bukti kabur']);

        $this->actingAs($renter)->put(route('payments.update', $payment), ['rental_id' => $rental->id, 'method' => 'qris'])
            ->assertSessionHasErrors(['proof_image' => 'Unggah bukti pembayaran terlebih dahulu.']);
        $this->assertSame('rejected', $payment->refresh()->status);
        $this->assertSame('Bukti kabur', $payment->reject_reason);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_renter_cannot_delete_or_edit_a_booking_after_payment_is_recorded(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $rental = Rental::factory()->for($renter)->create();
        Payment::factory()->for($rental)->create();
        $this->actingAs($renter)->put(route('rentals.update', $rental), $this->rentalPayload($item))->assertForbidden();
        $this->delete(route('rentals.destroy', $rental))->assertForbidden();
        $this->assertModelExists($rental);
    }

    public function test_rental_filter_and_pagination_keep_owner_scope_and_query_string(): void
    {
        $renter = $this->userWithRole('penyewa');
        Rental::factory()->count(11)->for($renter)->sequence(fn ($sequence) => ['code' => 'KMI-FILTER-'.str_pad((string) $sequence->index, 2, '0', STR_PAD_LEFT)])->create(['status' => 'approved']);
        Rental::factory()->for($renter)->create(['code' => 'KMI-PENDING-OWN', 'status' => 'pending']);
        Rental::factory()->create(['code' => 'KMI-FILTER-OTHER', 'status' => 'approved']);

        $this->actingAs($renter)->get(route('rentals.index', ['q' => 'FILTER', 'status' => 'approved']))
            ->assertOk()->assertViewHas('records', fn ($records): bool => $records->total() === 11 && $records->count() === 10)
            ->assertSee('q=FILTER&amp;status=approved&amp;page=2', false)
            ->assertDontSee('KMI-PENDING-OWN')->assertDontSee('KMI-FILTER-OTHER');
        $this->get(route('rentals.index', ['q' => 'FILTER', 'status' => 'approved', 'page' => 2]))
            ->assertOk()->assertViewHas('records', fn ($records): bool => $records->count() === 1)
            ->assertDontSee('KMI-FILTER-OTHER');
    }

    public function test_payment_filter_and_pagination_keep_owner_scope_and_query_string(): void
    {
        $renter = $this->userWithRole('penyewa');
        $rentals = Rental::factory()->count(11)->for($renter)->sequence(fn ($sequence) => ['code' => 'KMI-PAY-FILTER-'.str_pad((string) $sequence->index, 2, '0', STR_PAD_LEFT)])->create();

        foreach ($rentals as $rental) {
            Payment::factory()->for($rental)->create();
        }

        $otherRental = Rental::factory()->create(['code' => 'KMI-PAY-FILTER-OTHER']);
        Payment::factory()->for($otherRental)->create();
        $this->actingAs($renter)->get(route('payments.index', ['q' => 'PAY-FILTER', 'status' => 'pending']))
            ->assertOk()->assertViewHas('records', fn ($records): bool => $records->total() === 11 && $records->count() === 10)
            ->assertSee('q=PAY-FILTER&amp;status=pending&amp;page=2', false)->assertDontSee('KMI-PAY-FILTER-OTHER');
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

    /** @return array{start_date: string, end_date: string, items: array<array{item_id: int, qty: int}>} */
    private function rentalPayload(Item $item): array
    {
        return ['start_date' => '2026-12-20', 'end_date' => '2026-12-22', 'items' => [['item_id' => $item->id, 'qty' => 2]]];
    }
}

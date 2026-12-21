<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_renter_can_review_a_returned_item_and_the_rating_is_public(): void
    {
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $rental = Rental::factory()->for($renter)->create(['status' => 'returned']);
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 25000]);

        $this->actingAs($renter)->get(route('item-reviews.create', [$rental, $item]))
            ->assertOk()->assertSee($item->name);

        $this->post(route('item-reviews.store', [$rental, $item]), [
            'rating' => 5,
            'comment' => 'Perlengkapannya bersih dan berfungsi baik.',
        ])->assertRedirect(route('catalog.show', $item));

        $this->assertDatabaseHas('item_reviews', [
            'rental_id' => $rental->id,
            'item_id' => $item->id,
            'rating' => 5,
            'comment' => 'Perlengkapannya bersih dan berfungsi baik.',
        ]);

        $this->get(route('catalog.show', $item))->assertOk()
            ->assertSee('★ 5.0')->assertSee('Perlengkapannya bersih dan berfungsi baik.')
            ->assertSee($renter->name);
        $this->get(route('catalog.index'))->assertOk()->assertSee('★ 5.0');
    }

    public function test_only_the_owner_can_review_an_item_after_it_is_returned(): void
    {
        $owner = $this->userWithRole('penyewa');
        $otherRenter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $rental = Rental::factory()->for($owner)->create(['status' => 'returned']);
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 25000]);

        $this->actingAs($otherRenter)->post(route('item-reviews.store', [$rental, $item]), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($owner)->post(route('item-reviews.store', [$rental, Item::factory()->create()]), ['rating' => 5])
            ->assertForbidden();

        $rental->update(['status' => 'rented']);
        $this->actingAs($owner)->post(route('item-reviews.store', [$rental, $item]), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('item_reviews', 0);
    }

    public function test_a_rental_item_can_only_be_reviewed_once_and_rating_must_be_between_one_and_five(): void
    {
        $renter = $this->userWithRole('penyewa');
        $item = Item::factory()->create();
        $rental = Rental::factory()->for($renter)->create(['status' => 'returned']);
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 25000]);
        $this->actingAs($renter);

        $this->post(route('item-reviews.store', [$rental, $item]), ['rating' => 0])
            ->assertSessionHasErrors('rating');
        $this->post(route('item-reviews.store', [$rental, $item]), ['rating' => 5])
            ->assertSessionHasNoErrors();
        $this->post(route('item-reviews.store', [$rental, $item]), ['rating' => 4])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('item_reviews', 1);
    }

    private function userWithRole(string $role): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}

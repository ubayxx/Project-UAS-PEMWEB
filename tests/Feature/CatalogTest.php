<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_show_equipment_with_valid_photo_fallbacks(): void
    {
        Storage::fake('public');
        $item = Item::factory()->create(['name' => 'Tenda Rinjani', 'image' => 'missing.jpg']);

        $this->get(route('home'))->assertOk()->assertSee('Sewa gampang,')->assertSee('Tenda Rinjani');
        $this->get(route('catalog.show', $item))->assertOk()->assertSee('Tenda Rinjani')->assertSee('images/item-placeholder.jpg');
    }

    public function test_catalog_uses_product_photo_when_no_uploaded_photo_exists(): void
    {
        Storage::fake('public');
        Item::factory()->create(['name' => 'Bantal Tiup', 'image' => 'missing.jpg']);

        $this->get(route('catalog.index'))->assertOk()
            ->assertSee('images/products/bantal-tiup.jpg');
    }

    public function test_catalog_cards_do_not_show_the_illustration_badge(): void
    {
        Item::factory()->create(['name' => 'Bantal Tiup']);

        $this->get(route('catalog.index'))->assertOk()
            ->assertDontSee('Foto ilustrasi');
    }

    public function test_uploaded_photo_takes_precedence_over_product_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('bantal-tiup.jpg', 'photo');
        $item = Item::factory()->create(['name' => 'Bantal Tiup', 'image' => 'bantal-tiup.jpg']);

        $this->get(route('catalog.show', $item))->assertOk()
            ->assertSee('/storage/bantal-tiup.jpg');
    }

    public function test_search_and_category_filters_are_combined_and_retained_in_pagination(): void
    {
        $category = Category::factory()->create(['slug' => 'tenda']);
        Item::factory()->count(13)->for($category)->sequence(fn ($sequence) => ['name' => 'Tenda '.$sequence->index])->create();
        Item::factory()->create(['name' => 'Tenda kategori lain']);
        Item::factory()->for($category)->create(['name' => 'Matras']);

        $this->get(route('catalog.index', ['q' => 'Tenda', 'category' => 'tenda']))
            ->assertOk()->assertDontSee('Tenda kategori lain')->assertDontSee('Matras')
            ->assertViewHas('items', fn ($items): bool => $items->total() === 13 && $items->count() === 12)
            ->assertSee('category=tenda', false)->assertSee('page=2', false);
    }

    public function test_catalog_counts_only_current_reservations_in_available_stock(): void
    {
        $this->freezeTime();
        $item = Item::factory()->create(['stock' => 6]);
        $rental = Rental::factory()->create(['start_date' => today(), 'end_date' => today()->addDay(), 'status' => 'approved']);
        $rental->items()->attach($item, ['qty' => 2, 'price_per_day' => 25000, 'subtotal' => 100000]);
        $future = Rental::factory()->create(['start_date' => today()->addDays(10), 'end_date' => today()->addDays(12), 'status' => 'approved']);
        $future->items()->attach($item, ['qty' => 3, 'price_per_day' => 25000, 'subtotal' => 225000]);

        $this->get(route('catalog.index'))->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->first()->available_stock === 4);
    }

    public function test_public_catalog_escapes_equipment_names(): void
    {
        Item::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->get(route('catalog.index'))->assertOk()
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_each_role_dashboard_and_allowed_management_pages_render(): void
    {
        $this->seed(RoleSeeder::class);
        foreach (['superadmin' => ['users.index', 'categories.index', 'rentals.index', 'payments.index'], 'staf_gudang' => ['items.index', 'rentals.index'], 'kasir' => ['rentals.index', 'payments.index'], 'penyewa' => ['rentals.index', 'payments.index']] as $role => $routes) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $this->actingAs($user)->get(route('dashboard.'.$role))->assertOk();
            foreach ($routes as $route) {
                $this->get(route($route))->assertOk();
            }
        }
    }
}

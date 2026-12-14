<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public static function inventoryResources(): array
    {
        return ['users' => ['users'], 'categories' => ['categories'], 'items' => ['items']];
    }

    #[DataProvider('inventoryResources')]
    public function test_guests_are_redirected_to_login_for_management_pages(string $resource): void
    {
        $this->get(route($resource.'.index'))->assertRedirect(route('login'));
    }

    public static function refusedRoles(): array
    {
        return [
            'warehouse cannot manage users' => ['staf_gudang', 'users'],
            'cashier cannot manage users' => ['kasir', 'users'],
            'renter cannot manage users' => ['penyewa', 'users'],
            'warehouse cannot manage categories' => ['staf_gudang', 'categories'],
            'cashier cannot manage categories' => ['kasir', 'categories'],
            'renter cannot manage categories' => ['penyewa', 'categories'],
            'admin cannot manage inventory' => ['superadmin', 'items'],
            'cashier cannot manage inventory' => ['kasir', 'items'],
            'renter cannot manage inventory' => ['penyewa', 'items'],
        ];
    }

    #[DataProvider('refusedRoles')]
    public function test_roles_without_access_cannot_read_or_create_records(string $role, string $resource): void
    {
        $actor = $this->actor($role);

        $this->actingAs($actor)->get(route($resource.'.index'))->assertForbidden();
        $this->actingAs($actor)->post(route($resource.'.store'), [])->assertForbidden();
    }

    public function test_admin_can_create_a_user_with_a_hashed_password_and_selected_role(): void
    {
        $admin = $this->actor('superadmin');

        $response = $this->actingAs($admin)->post(route('users.store'), [
            ...$this->userPayload(),
            'email_verified_at' => now(),
            'avatar' => 'untrusted.jpg',
        ]);

        $response->assertRedirect(route('users.index'))->assertSessionHas('success');
        $user = User::where('username', 'pengguna_baru')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertTrue($user->hasRole('penyewa'));
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->avatar);
    }

    public function test_admin_can_read_search_and_paginate_users_with_escaped_names(): void
    {
        $admin = $this->actor('superadmin');
        User::factory()->count(10)->create();
        User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertViewHas('records', fn ($records): bool => $records->total() === 12 && $records->count() === 10);
        $this->actingAs($admin)->get(route('users.index', ['q' => 'alert']))
            ->assertOk()
            ->assertViewHas('records', fn ($records): bool => $records->total() === 1);
        $this->actingAs($admin)->get(route('users.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('records', fn ($records): bool => $records->count() === 2);
    }

    public function test_admin_can_read_categories_and_search_by_name(): void
    {
        $admin = $this->actor('superadmin');
        Category::factory()->create(['name' => 'Tenda keluarga']);
        Category::factory()->create(['name' => 'Peralatan masak']);

        $this->actingAs($admin)->get(route('categories.index'))
            ->assertOk()->assertSee('Tenda keluarga')->assertSee('Peralatan masak');
        $this->actingAs($admin)->get(route('categories.index', ['q' => 'Tenda']))
            ->assertOk()->assertSee('Tenda keluarga')->assertDontSee('Peralatan masak')
            ->assertViewHas('records', fn ($records): bool => $records->total() === 1);
    }

    public function test_warehouse_staff_can_read_items_and_search_by_brand(): void
    {
        $staff = $this->actor('staf_gudang');
        Item::factory()->create(['name' => 'Tenda keluarga', 'brand' => 'Eiger']);
        Item::factory()->create(['name' => 'Kompor portable', 'brand' => 'Consina']);

        $this->actingAs($staff)->get(route('items.index'))
            ->assertOk()->assertSee('Tenda keluarga')->assertSee('Kompor portable');
        $this->actingAs($staff)->get(route('items.index', ['q' => 'Consina']))
            ->assertOk()->assertSee('Kompor portable')->assertDontSee('Tenda keluarga')
            ->assertViewHas('records', fn ($records): bool => $records->total() === 1);
    }

    public function test_admin_can_change_role_and_email_without_changing_an_empty_password(): void
    {
        $admin = $this->actor('superadmin');
        $user = User::factory()->create();
        $user->assignRole('penyewa');
        $previousPassword = $user->password;

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            ...$this->userPayload(),
            'password' => '',
            'role' => 'kasir',
        ]);

        $response->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame($previousPassword, $user->password);
        $this->assertSame('pengguna@kemahin.test', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('kasir'));
        $this->assertFalse($user->hasRole('penyewa'));
    }

    public function test_admin_can_delete_a_user_without_transactions(): void
    {
        $admin = $this->actor('superadmin');
        $user = User::factory()->create();
        $user->assignRole('penyewa');

        $response = $this->actingAs($admin)->delete(route('users.destroy', $user));

        $response->assertRedirect(route('users.index'))->assertSessionHas('success');
        $this->assertModelMissing($user);
    }

    public function test_admin_cannot_delete_the_active_account(): void
    {
        $admin = $this->actor('superadmin');

        $response = $this->actingAs($admin)->from(route('users.index'))->delete(route('users.destroy', $admin));

        $response->assertRedirect(route('users.index'))->assertSessionHas('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        $this->assertModelExists($admin);
    }

    public function test_admin_cannot_demote_the_active_account(): void
    {
        $admin = $this->actor('superadmin');

        $response = $this->actingAs($admin)->from(route('users.index'))->put(route('users.update', $admin), [
            ...$this->userPayload(),
            'role' => 'penyewa',
            '_modal' => 'edit-'.$admin->id,
        ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['role' => 'Role akun yang sedang digunakan tidak dapat diturunkan.'])
            ->assertSessionHasInput('_modal', 'edit-'.$admin->id);
        $this->assertTrue($admin->fresh()->hasRole('superadmin'));
    }

    public function test_admin_cannot_delete_a_user_with_rentals(): void
    {
        $admin = $this->actor('superadmin');
        $user = User::factory()->create();
        Rental::factory()->for($user)->create();

        $response = $this->actingAs($admin)->from(route('users.index'))->delete(route('users.destroy', $user));

        $response->assertRedirect(route('users.index'))->assertSessionHas('error');
        $this->assertModelExists($user);
    }

    public function test_duplicate_username_and_email_are_rejected_without_creating_a_user(): void
    {
        $admin = $this->actor('superadmin');
        User::factory()->create(['username' => 'pengguna_baru', 'email' => 'pengguna@kemahin.test']);

        $response = $this->actingAs($admin)->post(route('users.store'), $this->userPayload());

        $response->assertSessionHasErrors([
            'username' => 'Username sudah digunakan.',
            'email' => 'Alamat email sudah digunakan.',
        ]);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_create_a_category_with_an_automatic_slug(): void
    {
        $admin = $this->actor('superadmin');

        $response = $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Peralatan Tenda']);

        $response->assertRedirect(route('categories.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Peralatan Tenda', 'slug' => 'peralatan-tenda', 'description' => '', 'icon' => 'tent']);
    }

    public function test_admin_can_update_a_category_without_unique_slug_conflict(): void
    {
        $admin = $this->actor('superadmin');
        $category = Category::factory()->create();

        $response = $this->actingAs($admin)->put(route('categories.update', $category), [
            'name' => 'Tenda keluarga',
            'slug' => $category->slug,
            'description' => 'Pilihan tenda untuk keluarga.',
            'icon' => 'tent',
        ]);

        $response->assertRedirect(route('categories.index'))->assertSessionHasNoErrors();
        $this->assertSame('Tenda keluarga', $category->fresh()->name);
    }

    public function test_admin_can_delete_an_empty_category(): void
    {
        $admin = $this->actor('superadmin');
        $category = Category::factory()->create();

        $response = $this->actingAs($admin)->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'))->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $admin = $this->actor('superadmin');
        $item = Item::factory()->create();

        $response = $this->actingAs($admin)->from(route('categories.index'))->delete(route('categories.destroy', $item->category));

        $response->assertRedirect(route('categories.index'))->assertSessionHas('error');
        $this->assertModelExists($item->category);
        $this->assertModelExists($item);
    }

    public function test_duplicate_category_slug_does_not_overwrite_the_existing_category(): void
    {
        $admin = $this->actor('superadmin');
        $category = Category::factory()->create(['name' => 'Tenda', 'slug' => 'tenda']);

        $response = $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Tenda']);

        $response->assertSessionHasErrors(['slug' => 'Slug kategori sudah digunakan.']);
        $this->assertSame('Tenda', $category->fresh()->name);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_warehouse_staff_can_create_an_item_and_store_its_photo(): void
    {
        Storage::fake('public');
        $staff = $this->actor('staf_gudang');
        $category = Category::factory()->create();
        $image = $this->imageUpload('tenda.jpg');

        $response = $this->actingAs($staff)->post(route('items.store'), [
            ...$this->itemPayload($category),
            'image' => $image,
        ]);

        $response->assertRedirect(route('items.index'))->assertSessionHasNoErrors();
        $item = Item::where('name', 'Tenda keluarga')->firstOrFail();
        $this->assertSame($category->id, $item->category_id);
        $this->assertSame('75000.00', $item->daily_price);
        $this->assertSame(6, $item->stock);
        Storage::disk('public')->assertExists($item->image);
    }

    public function test_item_without_a_photo_can_be_created_with_an_empty_storage_path(): void
    {
        $staff = $this->actor('staf_gudang');
        $category = Category::factory()->create();

        $response = $this->actingAs($staff)->post(route('items.store'), $this->itemPayload($category));

        $response->assertRedirect(route('items.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('items', ['name' => 'Tenda keluarga', 'image' => '']);
    }

    public function test_failed_photo_storage_does_not_create_an_item(): void
    {
        $staff = $this->actor('staf_gudang');
        $category = Category::factory()->create();
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFile')->once()->with('items', Mockery::type(UploadedFile::class))->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        $response = $this->actingAs($staff)->post(route('items.store'), [
            ...$this->itemPayload($category),
            'image' => $this->imageUpload('tenda.png'),
        ]);

        $response->assertSessionHasErrors(['image' => 'Foto gagal disimpan. Silakan unggah kembali.']);
        $this->assertDatabaseCount('items', 0);
    }

    public function test_failed_replacement_photo_preserves_the_existing_item_and_image(): void
    {
        $staff = $this->actor('staf_gudang');
        $item = Item::factory()->create(['image' => 'items/original.png', 'stock' => 10]);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFile')->once()->with('items', Mockery::type(UploadedFile::class))->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        $response = $this->actingAs($staff)->put(route('items.update', $item), [
            ...$this->itemPayload($item->category),
            'image' => $this->imageUpload('tenda.png'),
        ]);

        $response->assertSessionHasErrors(['image' => 'Foto gagal disimpan. Silakan unggah kembali.']);
        $this->assertSame('items/original.png', $item->fresh()->image);
        $this->assertSame(10, $item->fresh()->stock);
    }

    public function test_replacing_an_item_photo_removes_the_previous_file(): void
    {
        Storage::fake('public');
        $staff = $this->actor('staf_gudang');
        $previousImage = Storage::disk('public')->putFile('items', $this->imageUpload('lama.jpg'));
        $item = Item::factory()->create(['image' => $previousImage]);

        $response = $this->actingAs($staff)->put(route('items.update', $item), [
            ...$this->itemPayload($item->category),
            'stock' => 8,
            'image' => $this->imageUpload('baru.png'),
        ]);

        $response->assertRedirect(route('items.index'))->assertSessionHasNoErrors();
        $this->assertSame(8, $item->fresh()->stock);
        Storage::disk('public')->assertMissing($previousImage);
        Storage::disk('public')->assertExists($item->fresh()->image);
    }

    public function test_updating_an_item_without_a_new_photo_preserves_the_existing_photo(): void
    {
        Storage::fake('public');
        $staff = $this->actor('staf_gudang');
        $image = Storage::disk('public')->putFile('items', $this->imageUpload('tenda.jpg'));
        $item = Item::factory()->create(['image' => $image]);

        $response = $this->actingAs($staff)->put(route('items.update', $item), $this->itemPayload($item->category));

        $response->assertRedirect(route('items.index'))->assertSessionHasNoErrors();
        $this->assertSame($image, $item->fresh()->image);
        Storage::disk('public')->assertExists($image);
    }

    public function test_deleting_an_item_removes_its_photo(): void
    {
        Storage::fake('public');
        $staff = $this->actor('staf_gudang');
        $image = Storage::disk('public')->putFile('items', $this->imageUpload('tenda.jpg'));
        $item = Item::factory()->create(['image' => $image]);

        $response = $this->actingAs($staff)->delete(route('items.destroy', $item));

        $response->assertRedirect(route('items.index'))->assertSessionHas('success');
        $this->assertModelMissing($item);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_item_used_in_a_rental_cannot_be_deleted(): void
    {
        $staff = $this->actor('staf_gudang');
        $item = Item::factory()->create();
        $rental = Rental::factory()->create();
        $rental->items()->attach($item, ['qty' => 1, 'price_per_day' => 25000, 'subtotal' => 75000]);

        $response = $this->actingAs($staff)->from(route('items.index'))->delete(route('items.destroy', $item));

        $response->assertRedirect(route('items.index'))->assertSessionHas('error');
        $this->assertModelExists($item);
    }

    public function test_negative_stock_and_price_cannot_be_saved(): void
    {
        $staff = $this->actor('staf_gudang');
        $category = Category::factory()->create();

        $response = $this->actingAs($staff)->post(route('items.store'), [
            ...$this->itemPayload($category),
            'stock' => -1,
            'daily_price' => -100,
        ]);

        $response->assertSessionHasErrors([
            'stock' => 'Stok tidak boleh kurang dari nol.',
            'daily_price' => 'Harga sewa tidak boleh kurang dari nol.',
        ]);
        $this->assertDatabaseCount('items', 0);
    }

    public function test_a_non_image_upload_cannot_be_saved_as_an_item_photo(): void
    {
        Storage::fake('public');
        $staff = $this->actor('staf_gudang');
        $category = Category::factory()->create();

        $response = $this->actingAs($staff)->post(route('items.store'), [
            ...$this->itemPayload($category),
            'image' => UploadedFile::fake()->create('program.php', 10, 'application/x-php'),
        ]);

        $response->assertSessionHasErrors(['image' => 'Foto harus berupa gambar.']);
        $this->assertDatabaseCount('items', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_stock_cannot_be_reduced_below_peak_overlapping_reservations(): void
    {
        $staff = $this->actor('staf_gudang');
        $item = Item::factory()->create(['stock' => 10]);
        $first = Rental::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-01-03', 'status' => 'pending']);
        $second = Rental::factory()->create(['start_date' => '2027-01-03', 'end_date' => '2027-01-05', 'status' => 'approved']);
        $first->items()->attach($item, ['qty' => 5, 'price_per_day' => 25000, 'subtotal' => 375000]);
        $second->items()->attach($item, ['qty' => 4, 'price_per_day' => 25000, 'subtotal' => 300000]);

        $response = $this->actingAs($staff)->put(route('items.update', $item), [
            ...$this->itemPayload($item->category),
            'stock' => 8,
        ]);

        $response->assertSessionHasErrors(['stock' => 'Stok tidak boleh kurang dari jumlah barang yang sudah dipesan pada tanggal yang sama.']);
        $this->assertSame(10, $item->fresh()->stock);
    }

    public function test_disjoint_reservations_do_not_prevent_a_valid_stock_reduction(): void
    {
        $staff = $this->actor('staf_gudang');
        $item = Item::factory()->create(['stock' => 10]);
        $first = Rental::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-01-03', 'status' => 'pending']);
        $second = Rental::factory()->create(['start_date' => '2027-01-04', 'end_date' => '2027-01-06', 'status' => 'approved']);
        $first->items()->attach($item, ['qty' => 5, 'price_per_day' => 25000, 'subtotal' => 375000]);
        $second->items()->attach($item, ['qty' => 4, 'price_per_day' => 25000, 'subtotal' => 300000]);

        $response = $this->actingAs($staff)->put(route('items.update', $item), [
            ...$this->itemPayload($item->category),
            'stock' => 5,
        ]);

        $response->assertRedirect(route('items.index'))->assertSessionHasNoErrors();
        $this->assertSame(5, $item->fresh()->stock);
    }

    private function imageUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xQAAAAASUVORK5CYII='));
    }

    private function actor(string $role): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array{name: string, username: string, email: string, phone: string, password: string, role: string}
     */
    private function userPayload(): array
    {
        return [
            'name' => 'Pengguna baru',
            'username' => 'pengguna_baru',
            'email' => 'pengguna@kemahin.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'penyewa',
        ];
    }

    /**
     * @return array{category_id: int, name: string, brand: string, daily_price: int, stock: int, condition: string, description: string}
     */
    private function itemPayload(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'name' => 'Tenda keluarga',
            'brand' => 'Eiger',
            'daily_price' => 75000,
            'stock' => 6,
            'condition' => 'Baik',
            'description' => 'Tenda untuk perjalanan keluarga.',
        ];
    }
}

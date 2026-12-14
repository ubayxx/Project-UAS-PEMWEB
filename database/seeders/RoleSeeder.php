<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByRole = [
            'superadmin' => ['manage_users', 'manage_roles', 'manage_categories', 'view_dashboard_graphs', 'export_reports'],
            'kasir' => ['verify_payments', 'record_fine_payments'],
            'staf_gudang' => ['manage_items', 'handover_items', 'process_returns'],
            'penyewa' => ['browse_catalog', 'create_rentals', 'upload_payment_proof', 'view_rental_qr', 'view_rental_history'],
        ];

        foreach ($permissionsByRole as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions(array_map(
                fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'),
                $permissions,
            ));
        }
    }
}

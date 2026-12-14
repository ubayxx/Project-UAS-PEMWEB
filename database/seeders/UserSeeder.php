<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Superadmin KemahIn', 'username' => 'admin_demo', 'email' => 'admin@kemahin.test', 'phone' => '081200000001', 'role' => 'superadmin'],
            ['name' => 'Kasir KemahIn', 'username' => 'kasir', 'email' => 'kasir@kemahin.test', 'phone' => '081200000002', 'role' => 'kasir'],
            ['name' => 'Staf Gudang KemahIn', 'username' => 'gudang', 'email' => 'gudang@kemahin.test', 'phone' => '081200000003', 'role' => 'staf_gudang'],
            ['name' => 'Penyewa Demo', 'username' => 'penyewa', 'email' => 'penyewa@kemahin.test', 'phone' => '081200000004', 'role' => 'penyewa'],
            ['name' => 'Andi Pratama', 'username' => 'andi_pratama', 'email' => 'andi@kemahin.test', 'phone' => '081200000005', 'role' => 'penyewa'],
            ['name' => 'Budi Santoso', 'username' => 'budi_santoso', 'email' => 'budi@kemahin.test', 'phone' => '081200000006', 'role' => 'penyewa'],
            ['name' => 'Citra Lestari', 'username' => 'citra_lestari', 'email' => 'citra@kemahin.test', 'phone' => '081200000007', 'role' => 'penyewa'],
            ['name' => 'Dewi Anggraini', 'username' => 'dewi_anggraini', 'email' => 'dewi@kemahin.test', 'phone' => '081200000008', 'role' => 'penyewa'],
            ['name' => 'Eko Wijaya', 'username' => 'eko_wijaya', 'email' => 'eko@kemahin.test', 'phone' => '081200000009', 'role' => 'penyewa'],
        ];

        foreach ($accounts as $account) {
            $user = User::where('username', $account['username'])->first();

            if ($user === null && $account['role'] !== 'penyewa') {
                $user = User::role($account['role'])->first();
            }

            $user ??= new User;
            $user->fill([
                'name' => $account['name'],
                'username' => $account['username'],
                'email' => $account['email'],
                'phone' => $account['phone'],
                'password' => $account['password'] ?? 'password',
                'email_verified_at' => now(),
            ])->save();

            $user->syncRoles([$account['role']]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Izin;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PeranSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Izin::semua() as $nama) {
            Permission::findOrCreate($nama, 'web');
        }

        foreach (Izin::PERAN as $peran => $izin) {
            $role = Role::findOrCreate($peran, 'web');
            $role->syncPermissions($izin === '*' ? Izin::semua() : $izin);
        }

        // Akun Superadmin pertama. Ganti email dan kata sandi di .env sebelum menjalankan seeder.
        $user = User::query()->firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'mr.uusafini@gmail.com')],
            [
                'name' => env('ADMIN_NAME', 'Uus Afini'),
                'password' => env('ADMIN_PASSWORD', 'ganti-kata-sandi-ini'),
                'job_title' => 'CEO',
                'is_active' => true,
            ],
        );
        $user->syncRoles(['Superadmin']);
    }
}

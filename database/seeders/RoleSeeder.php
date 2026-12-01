<?php

namespace Database\Seeders;

use App\Support\AppPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AppPermissions::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (AppPermissions::SYSTEM_ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        // findOrCreate di atas sempat menyimpan daftar permission yang masih kosong ke cache.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AppPermissions::DEFAULT_ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findByName($roleName, 'web');

            if ($role->permissions()->doesntExist()) {
                $role->syncPermissions($permissions);
            }
        }

        // Admin lolos semua pengecekan lewat Gate::before; permission tetap dicatat agar terlihat di UI.
        Role::findByName(AppPermissions::ROLE_ADMIN, 'web')->syncPermissions(AppPermissions::all());
    }
}

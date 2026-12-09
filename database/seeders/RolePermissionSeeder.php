<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Comprehensive Granular Permissions List (CRUD & Actions)
        $permissions = [
            // 1. Dashboard
            'dashboard-access',

            // 2. Manajemen Pengguna (Users)
            'user-access',
            'user-create',
            'user-update',
            'user-detail',
            'user-delete',

            // 3. Peran & Hak Akses (Roles)
            'role-access',
            'role-create',
            'role-update',
            'role-delete',

            // 4. Artikel & Blog (Articles)
            'article-access',
            'article-create',
            'article-update',
            'article-detail',
            'article-delete',

            // 5. Kategori Artikel (Categories)
            'category-access',
            'category-create',
            'category-update',
            'category-delete',

            // 6. Media Library
            'media-access',
            'media-create',
            'media-delete',

            // 7. Laporan Leads
            'lead-access',
            'lead-create',
            'lead-update',
            'lead-detail',
            'lead-delete',
            'lead-export',

            // 8. Laporan Visitor (Google Analytics)
            'visitor-access',
            'visitor-refresh',
            'visitor-export',

            // 9. Manajemen Menu (Menus)
            'menu-access',
            'menu-create',
            'menu-update',
            'menu-delete',

            // 10. Pencadangan Database & Assets (Backups)
            'backup-access',
            'backup-create',
            'backup-download',
            'backup-delete',

            // 11. Audit Activity Log
            'activity-log-access',
            'activity-log-detail',
            'activity-log-clear',
            'activity-log-delete',

            // 12. Pengaturan Web (Settings)
            'setting-access',
            'setting-update',
            'setting-cache-clear',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create / Update Super Admin Role
        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::all());

        // Create / Update Admin Role (Granted all operational permissions)
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::whereNotIn('name', [
            'activity-log-delete',
            'activity-log-clear', // Only super-admin can truncate activity logs
        ])->get());

        // Create / Update Regular User Role
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $userRole->syncPermissions([
            'dashboard-access',
        ]);
    }
}

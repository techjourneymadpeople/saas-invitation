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
        $registrar = app()[PermissionRegistrar::class];
        $previousTeamId = $registrar->getPermissionsTeamId();

        // Reset cached roles and permissions
        $registrar->forgetCachedPermissions();

        // Buat definisi role & permission bersifat global (roles.tenant_id = null) agar dapat dipakai lintas tenant
        if (config('permission.teams')) {
            $registrar->setPermissionsTeamId(null);
        }

        // Daftar permission granular (Platform + Tenant)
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

            // 13. Template & Builder (Platform)
            'template-access',
            'template-create',
            'template-update',
            'template-delete',
            'template-builder',
            'tenants.impersonate',

            // 13. Permission Dasar Tenant (SaaS Undangan)
            'tenant-manage',
            'event-access',
            'event-create',
            'event-update',
            'event-delete',
            'invitation-access',
            'invitation-create',
            'invitation-update',
            'invitation-publish',
            'invitation-delete',
            'guest-access',
            'guest-create',
            'guest-update',
            'guest-delete',
            'guest-import',
            'guest-export',
            'rsvp-access',
            'wish-moderate',
            'billing-access',
            'billing-manage',
            'checkin-access',
            'checkin-scan',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Role Platform: Super Admin (global)
        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::all());

        // Role Platform: Admin (operasional platform + kelola user)
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([
            'dashboard-access',
            'user-access',
            'user-create',
            'user-update',
            'user-detail',
            'user-delete',
            'lead-access',
            'lead-detail',
            'lead-update',
            'lead-export',
            'lead-delete',
            'visitor-access',
            'visitor-refresh',
            'article-access',
            'article-create',
            'article-update',
            'article-detail',
            'article-delete',
            'category-access',
            'category-create',
            'category-update',
            'category-delete',
            'media-access',
            'media-create',
            'media-delete',
            'template-access',
            'template-create',
            'template-update',
            'template-delete',
            'template-builder',
            'tenants.impersonate',
        ]);

        // Role Platform: Editor (hanya mengelola template undangan)
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editorRole->syncPermissions([
            'dashboard-access',
            'template-access',
            'template-create',
            'template-update',
            'template-delete',
            'template-builder',
            'media-access',
            'media-create',
        ]);

        // Role Platform: User (untuk pengguna yang registrasi, tanpa akses /admin)
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $userRole->syncPermissions([]);

        // Role Tenant: Tenant Owner
        $tenantOwnerRole = Role::firstOrCreate(['name' => 'tenant-owner', 'guard_name' => 'web']);
        $tenantOwnerRole->syncPermissions([
            'tenant-manage',
            'event-access',
            'event-create',
            'event-update',
            'event-delete',
            'invitation-access',
            'invitation-create',
            'invitation-update',
            'invitation-publish',
            'invitation-delete',
            'guest-access',
            'guest-create',
            'guest-update',
            'guest-delete',
            'guest-import',
            'guest-export',
            'rsvp-access',
            'wish-moderate',
            'billing-access',
            'billing-manage',
            'checkin-access',
            'checkin-scan',
            'media-access',
            'media-create',
            'media-delete',
        ]);

        // Role Tenant: Tenant Staff
        $tenantStaffRole = Role::firstOrCreate(['name' => 'tenant-staff', 'guard_name' => 'web']);
        $tenantStaffRole->syncPermissions([
            'event-access',
            'event-create',
            'event-update',
            'invitation-access',
            'invitation-create',
            'invitation-update',
            'invitation-publish',
            'guest-access',
            'guest-create',
            'guest-update',
            'guest-delete',
            'guest-import',
            'guest-export',
            'rsvp-access',
            'wish-moderate',
            'checkin-access',
            'checkin-scan',
            'media-access',
            'media-create',
        ]);

        // Role Tenant: Check-in Operator
        $checkinOperatorRole = Role::firstOrCreate(['name' => 'checkin-operator', 'guard_name' => 'web']);
        $checkinOperatorRole->syncPermissions([
            'guest-access',
            'checkin-access',
            'checkin-scan',
        ]);

        if (config('permission.teams')) {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}

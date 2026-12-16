<?php

namespace Database\Seeders;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (config('permission.teams')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        }

        // 1. Seed Roles & Permissions
        $this->call(RolePermissionSeeder::class);

        // 2. Seed Dynamic Menus
        $this->call(MenuSeeder::class);

        // 2b. Seed Sample Plans
        // $this->call(PlanSeeder::class);

        // 2c. Seed Template Categories & Design Styles
        $this->call(TemplateCategorySeeder::class);

        // 3. Create Super Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole('super-admin');

        // 3b. Create Demo Operational Admin User
        $operationalAdmin = User::firstOrCreate(
            ['email' => 'operasional@example.com'],
            [
                'name' => 'Admin Operasional',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $operationalAdmin->assignRole('admin');

        // 3c. Create Demo Template Editor User
        $editor = User::firstOrCreate(
            ['email' => 'editor@example.com'],
            [
                'name' => 'Editor Template',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $editor->assignRole('editor');

        // 4. Create Standard Demo User (User + Personal Tenant Owner)
        $user = User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Demo User',
                'phone' => '081200000001',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $user->assignRole('user');

        $demoTenant = Tenant::firstOrCreate(
            ['slug' => 'demo-user'],
            [
                'name' => 'Demo User',
                'type' => TenantType::Personal,
                'owner_id' => $user->id,
                'status' => TenantStatus::Active,
            ]
        );
        $demoTenant->users()->syncWithoutDetaching([$user->id]);
        if (! $user->current_tenant_id) {
            $user->forceFill(['current_tenant_id' => $demoTenant->id])->save();
        }
        if (config('permission.teams')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($demoTenant->id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
        $user->assignRole('tenant-owner');
        if (config('permission.teams')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}

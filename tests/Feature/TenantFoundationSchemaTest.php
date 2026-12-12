<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantFoundationSchemaTest extends TestCase
{
    public function test_tenants_tenant_user_and_users_columns_exist_with_expected_relations(): void
    {
        $this->assertTrue(Schema::hasColumns('tenants', [
            'id',
            'name',
            'slug',
            'type',
            'owner_id',
            'custom_domain',
            'branding',
            'status',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('tenant_user', [
            'id',
            'tenant_id',
            'user_id',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('users', [
            'phone',
            'current_tenant_id',
        ]));

        $owner = User::factory()->create(['phone' => '081234567890']);

        $tenant = Tenant::create([
            'name' => 'WO Harmoni',
            'slug' => 'wo-harmoni',
            'type' => TenantType::Wo,
            'owner_id' => $owner->id,
            'custom_domain' => 'harmoni.example.test',
            'branding' => ['primary_color' => '#112233'],
            'status' => TenantStatus::Active,
        ]);

        $tenant->users()->attach($owner->id);
        $owner->update(['current_tenant_id' => $tenant->id]);

        $tenant->refresh();
        $owner->refresh();

        $this->assertSame(TenantType::Wo, $tenant->type);
        $this->assertSame(TenantStatus::Active, $tenant->status);
        $this->assertSame(['primary_color' => '#112233'], $tenant->branding);
        $this->assertTrue($tenant->owner->is($owner));
        $this->assertTrue($owner->currentTenant->is($tenant));
        $this->assertTrue($owner->tenants->contains($tenant));
        $this->assertTrue($owner->ownedTenants->contains($tenant));
    }

    public function test_unique_constraints_on_tenants_and_tenant_user_are_enforced(): void
    {
        $owner = User::factory()->create();

        $tenant = Tenant::create([
            'name' => 'Tenant Satu',
            'slug' => 'tenant-unik',
            'type' => TenantType::Personal,
            'owner_id' => $owner->id,
            'custom_domain' => 'unik.example.test',
            'status' => TenantStatus::Active,
        ]);

        $tenant->users()->attach($owner->id);

        // Duplikat slug ditolak
        $slugFailed = false;
        try {
            Tenant::create([
                'name' => 'Tenant Dua',
                'slug' => 'tenant-unik',
                'type' => TenantType::Personal,
                'owner_id' => $owner->id,
                'status' => TenantStatus::Active,
            ]);
        } catch (QueryException) {
            $slugFailed = true;
        }
        $this->assertTrue($slugFailed, 'Duplikat slug tenant harus ditolak database.');

        // Duplikat custom_domain ditolak
        $domainFailed = false;
        try {
            Tenant::create([
                'name' => 'Tenant Tiga',
                'slug' => 'tenant-tiga',
                'type' => TenantType::Reseller,
                'owner_id' => $owner->id,
                'custom_domain' => 'unik.example.test',
                'status' => TenantStatus::Active,
            ]);
        } catch (QueryException) {
            $domainFailed = true;
        }
        $this->assertTrue($domainFailed, 'Duplikat custom_domain tenant harus ditolak database.');

        // Duplikat pasangan (tenant_id, user_id) ditolak
        $pivotFailed = false;
        try {
            $tenant->users()->attach($owner->id);
        } catch (QueryException) {
            $pivotFailed = true;
        }
        $this->assertTrue($pivotFailed, 'Duplikat pasangan tenant_id dan user_id harus ditolak database.');
    }

    public function test_role_permission_seeder_is_idempotent_and_uses_tenant_id_foreign_key(): void
    {
        $this->assertTrue(config('permission.teams'));
        $this->assertSame('tenant_id', config('permission.column_names.team_foreign_key'));
        $this->assertTrue(Schema::hasColumn('roles', 'tenant_id'));
        $this->assertTrue(Schema::hasColumn('model_has_roles', 'tenant_id'));
        $this->assertTrue(Schema::hasColumn('model_has_permissions', 'tenant_id'));

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        foreach (['super-admin', 'admin', 'editor', 'user', 'tenant-owner', 'tenant-staff', 'checkin-operator'] as $roleName) {
            $this->assertSame(
                1,
                Role::where('name', $roleName)->count(),
                "Role '{$roleName}' harus unik dan idempoten."
            );
        }
    }

    public function test_platform_roles_remain_global_and_tenant_roles_are_isolated_per_tenant(): void
    {
        $registrar = app(PermissionRegistrar::class);

        $superAdmin = User::factory()->create();
        $editor = User::factory()->create();
        $tenantUser = User::factory()->create();

        // Assign platform roles pada konteks platform (tenant_id = 0)
        $registrar->setPermissionsTeamId(0);
        $superAdmin->assignRole('super-admin');
        $editor->assignRole('editor');

        // Buat dua tenant terpisah
        $tenantA = Tenant::create([
            'name' => 'Tenant A',
            'slug' => 'tenant-a',
            'type' => TenantType::Wo,
            'owner_id' => $tenantUser->id,
            'status' => TenantStatus::Active,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Tenant B',
            'slug' => 'tenant-b',
            'type' => TenantType::Personal,
            'owner_id' => $tenantUser->id,
            'status' => TenantStatus::Active,
        ]);

        // Assign tenant-owner hanya di Tenant A, dan checkin-operator di Tenant B
        $registrar->setPermissionsTeamId($tenantA->id);
        $tenantUser->assignRole('tenant-owner');

        $registrar->setPermissionsTeamId($tenantB->id);
        $tenantUser->assignRole('checkin-operator');

        // Verifikasi isolasi role di Tenant A
        $registrar->setPermissionsTeamId($tenantA->id);
        $tenantUser->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($tenantUser->hasRole('tenant-owner'));
        $this->assertFalse($tenantUser->hasRole('checkin-operator'));
        $this->assertTrue($tenantUser->hasPermissionTo('event-create'));

        // Verifikasi isolasi role di Tenant B
        $registrar->setPermissionsTeamId($tenantB->id);
        $tenantUser->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertFalse($tenantUser->hasRole('tenant-owner'));
        $this->assertTrue($tenantUser->hasRole('checkin-operator'));
        $this->assertFalse($tenantUser->hasPermissionTo('event-create'));
        $this->assertTrue($tenantUser->hasPermissionTo('checkin-scan'));

        // Super Admin tetap lolos Gate::allows meski konteks tenant sedang aktif pada Tenant A
        $registrar->setPermissionsTeamId($tenantA->id);
        $this->assertTrue(Gate::forUser($superAdmin)->allows('setting-update'));

        // Editor tetap memiliki role & permission di konteks platform (tenant_id = 0)
        $registrar->setPermissionsTeamId(0);
        $editor->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($editor->hasRole('editor'));
        $this->assertTrue($editor->hasPermissionTo('template-create'));
        $this->assertFalse($editor->hasPermissionTo('article-create'));
    }
}

<?php

namespace Tests\Concerns;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait CreatesTenantUsers
{
    /**
     * Buat user baru beserta tenant miliknya, pivot tenant_user, current_tenant_id, dan role tenant.
     *
     * @param  array<string, mixed>  $userAttributes
     * @param  array<string, mixed>  $tenantAttributes
     * @return array{user: User, tenant: Tenant}
     */
    protected function createTenantWithUser(
        array $userAttributes = [],
        array $tenantAttributes = [],
        string $role = 'tenant-owner',
    ): array {
        $user = User::factory()->create($userAttributes);

        $tenantName = $tenantAttributes['name'] ?? 'Tenant '.$user->name;
        $tenantSlug = $tenantAttributes['slug'] ?? Str::slug($tenantName).'-'.Str::lower(Str::random(5));

        $tenant = Tenant::create(array_merge([
            'name' => $tenantName,
            'slug' => $tenantSlug,
            'type' => TenantType::Personal,
            'owner_id' => $user->id,
            'status' => TenantStatus::Active,
        ], $tenantAttributes));

        $this->attachUserToTenant($user, $tenant, $role, setAsCurrent: true);

        return [
            'user' => $user->fresh(),
            'tenant' => $tenant->fresh(),
        ];
    }

    /**
     * Kaitkan user ke tenant melalui tenant_user dan tetapkan role pada konteks tenant tersebut.
     */
    protected function attachUserToTenant(
        User $user,
        Tenant $tenant,
        string $role = 'tenant-staff',
        bool $setAsCurrent = false,
    ): void {
        if (! $tenant->users()->where('users.id', $user->id)->exists()) {
            $tenant->users()->attach($user->id);
        }

        if ($setAsCurrent) {
            $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            if (config('permission.teams')) {
                $registrar->setPermissionsTeamId($tenant->id);
            }

            if (Role::where('name', $role)->exists()) {
                $user->assignRole($role);
            }
        } finally {
            if (config('permission.teams')) {
                $registrar->setPermissionsTeamId($previousTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }
        }
    }

    /**
     * Aktifkan konteks tenant dan login sebagai user pada test.
     */
    protected function actingAsTenant(User $user, Tenant $tenant): static
    {
        $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        app(TenantContext::class)->set($tenant);

        if (config('permission.teams')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $this->actingAs($user);
    }
}

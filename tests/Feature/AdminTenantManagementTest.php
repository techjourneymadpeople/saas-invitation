<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Menu;
use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class AdminTenantManagementTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_admin_and_super_admin_can_list_view_update_and_suspend_tenants(): void
    {
        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $admin = User::where('email', 'operasional@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        // MenuSeeder menyertakan Manajemen Tenant
        $this->assertTrue(Menu::where('route', 'admin.tenants.index')->exists());

        // List & search
        $this->actingAs($admin)
            ->get(route('admin.tenants.index', ['search' => $tenant->slug]))
            ->assertOk()
            ->assertSee($tenant->name);

        // Detail & edit view
        $this->actingAs($admin)
            ->get(route('admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee($owner->email);

        $this->actingAs($admin)
            ->get(route('admin.tenants.edit', $tenant))
            ->assertOk();

        // Update tipe, status, & custom_domain
        $this->actingAs($admin)
            ->put(route('admin.tenants.update', $tenant), [
                'name' => 'WO Harmoni Updated',
                'type' => TenantType::Wo->value,
                'status' => TenantStatus::Active->value,
                'custom_domain' => 'undangan.harmoni.test',
            ])->assertRedirect(route('admin.tenants.show', $tenant));

        $tenant->refresh();
        $this->assertSame('WO Harmoni Updated', $tenant->name);
        $this->assertSame(TenantType::Wo, $tenant->type);
        $this->assertSame('undangan.harmoni.test', $tenant->custom_domain);

        // Suspend tenant -> akses /app terblokir oleh SetTenantContext
        $this->actingAs($admin)
            ->post(route('admin.tenants.toggle-status', $tenant))
            ->assertRedirect();

        $this->assertSame(TenantStatus::Suspended, $tenant->fresh()->status);

        $this->actingAs($owner)
            ->get(route('app.dashboard'))
            ->assertForbidden();
    }

    public function test_editor_and_user_are_forbidden_from_admin_tenant_management(): void
    {
        $tenant = Tenant::where('slug', 'demo-user')->firstOrFail();
        $editor = User::where('email', 'editor@example.com')->firstOrFail();
        $user = User::where('email', 'user@example.com')->firstOrFail();

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($editor)->get(route('admin.tenants.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.tenants.show', $tenant))->assertForbidden();

        $this->actingAs($user)->get(route('admin.tenants.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.tenants.toggle-status', $tenant))->assertForbidden();
    }
}

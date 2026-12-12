<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PlatformRoleMatrixTest extends TestCase
{
    public function test_super_admin_can_access_all_admin_and_system_routes(): void
    {
        $superAdmin = User::where('email', 'admin@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.backups.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.plans.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.templates.index'))->assertOk();
    }

    public function test_operational_admin_can_manage_operations_and_users_but_cannot_access_system_config(): void
    {
        $admin = User::where('email', 'operasional@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        // Boleh operasional & kelola user
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.leads.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.plans.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.promos.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.templates.index'))->assertOk();

        // Tidak boleh konfigurasi sistem
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.backups.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.menus.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.activity-logs.index'))->assertForbidden();
    }

    public function test_editor_can_only_manage_invitation_templates_including_delete(): void
    {
        $editor = User::where('email', 'editor@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($editor)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($editor)->get(route('admin.templates.index'))->assertOk();

        $template = Template::create([
            'name' => 'Template Editor Uji',
            'slug' => 'template-editor-uji',
            'status' => TemplateStatus::Draft,
        ]);

        $this->actingAs($editor)
            ->delete(route('admin.templates.destroy', $template))
            ->assertRedirect(route('admin.templates.index'));

        // Tidak boleh akses artikel, user, order, role, atau pengaturan
        $this->actingAs($editor)->get(route('admin.articles.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_registered_demo_user_can_access_app_and_is_forbidden_from_admin(): void
    {
        $user = User::where('email', 'user@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->assertTrue($user->hasRole('user'));
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.templates.index'))->assertForbidden();

        $this->actingAs($user)->get(route('app.dashboard'))->assertOk();
    }
}

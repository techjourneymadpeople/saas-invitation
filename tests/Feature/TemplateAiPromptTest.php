<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TemplateCategorySeeder;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateAiPromptTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(TemplateCategorySeeder::class);
    }

    public function test_only_super_admin_can_view_and_access_ai_studio_base_prompt(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $regularUser = User::factory()->create();
        $regularUser->assignRole('user');

        // Guest redirected to login
        $this->get(route('admin.templates.ai-prompt'))->assertRedirect('/login');

        // Non-super-admin roles forbidden (403) and button hidden on /admin/templates
        $this->actingAs($admin)->get(route('admin.templates.ai-prompt'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.templates.index'))->assertStatus(200)->assertDontSee('Base Prompt AI Studio');

        $this->actingAs($editor)->get(route('admin.templates.ai-prompt'))->assertStatus(403);
        $this->actingAs($editor)->get(route('admin.templates.index'))->assertStatus(200)->assertDontSee('Base Prompt AI Studio');

        $this->actingAs($regularUser)->get(route('admin.templates.ai-prompt'))->assertStatus(403);

        // Super Admin can access and sees prompt builder + category options
        $this->actingAs($superAdmin)->get(route('admin.templates.index'))
            ->assertStatus(200)
            ->assertSee('Base Prompt AI Studio');

        $this->actingAs($superAdmin)->get(route('admin.templates.ai-prompt'))
            ->assertStatus(200)
            ->assertSee('Generator Base Prompt')
            ->assertSee('Pernikahan (Wedding)')
            ->assertSee('Minimalis / Clean')
            ->assertSee('Galeri Foto Pre-Wedding')
            ->assertSee('person.child_name')
            ->assertSee('org.name')
            ->assertSee('manifest.json');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\TemplateStatus;
use App\Models\Event;
use App\Models\Template;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TemplateManagementTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_admin_can_crud_publish_archive_and_version_templates_with_invitation_pinning(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('super-admin');

        // 1. Create template
        $this->actingAs($admin)->post(route('admin.templates.store'), [
            'name' => 'Template Nusantara',
            'slug' => 'template-nusantara',
            'category' => 'wedding',
            'thumbnail_url' => '/storage/thumb.webp',
            'is_premium' => '1',
        ])->assertRedirect();

        $template = Template::where('slug', 'template-nusantara')->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->is_premium);
        $this->assertSame(TemplateStatus::Draft, $template->status);

        // 2. Index + Search/Filter
        $this->actingAs($admin)
            ->get(route('admin.templates.index', ['search' => 'Nusantara', 'status' => 'draft']))
            ->assertStatus(200)
            ->assertSee('Template Nusantara');

        // 3. Edit & Update metadata
        $this->actingAs($admin)->get(route('admin.templates.edit', $template))->assertStatus(200);
        $this->actingAs($admin)->put(route('admin.templates.update', $template), [
            'name' => 'Template Nusantara Baru',
            'slug' => 'template-nusantara',
            'category' => 'khitan',
            'thumbnail_url' => '/storage/thumb-v2.webp',
            'is_premium' => '0',
            'status' => TemplateStatus::Draft->value,
        ])->assertRedirect(route('admin.templates.edit', $template));

        $template->refresh();
        $this->assertSame('Template Nusantara Baru', $template->name);
        $this->assertFalse($template->is_premium);

        // 4. Publish v1
        $this->actingAs($admin)->post(route('admin.templates.publish', $template))
            ->assertRedirect(route('admin.templates.edit', $template));

        $template->refresh();
        $v1 = $template->versions()->where('version', 1)->first();
        $this->assertSame(TemplateStatus::Published, $template->status);
        $this->assertNotNull($v1->published_at);

        // 5. Undangan menunjuk versi tertentu (v1)
        ['user' => $tenantUser, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($tenantUser, $tenant);
        $event = Event::create([
            'name' => 'Acara Pakai Template',
            'type' => EventType::Wedding,
            'slug' => 'acara-pakai-template',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $invitation = $event->invitations()->create([
            'title' => 'Undangan V1',
            'slug' => 'undangan-v1',
            'template_version_id' => $v1->id,
            'is_published' => true,
        ]);

        // 6. Perubahan pada versi terbit membuat versi baru v2 tanpa mengubah v1 atau undangan
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->unsetRelation('roles')->unsetRelation('permissions');

        $this->actingAs($admin)->postJson(route('admin.templates.builder.save', $template), [
            'data' => ['pages' => [['component' => '<section>{{couple.names}}</section>']]],
            'html' => '<section>{{couple.names}}</section>',
            'css' => 'section{padding:16px;}',
        ])->assertStatus(200)->assertJsonPath('version', 2);

        $v2 = $template->versions()->where('version', 2)->first();
        $this->assertNotNull($v2);
        $this->assertNull($v2->published_at);
        $this->assertSame('<section>{{couple.names}}</section>', $v2->html);
        $this->assertSame('couple.names', $v2->fields[0]['key'] ?? null);

        // Undangan tetap menunjuk v1
        $this->assertSame($v1->id, $invitation->fresh()->templateVersion->id);

        // 7. Archive & Soft Delete
        $this->actingAs($admin)->post(route('admin.templates.archive', $template))
            ->assertRedirect(route('admin.templates.index'));
        $this->assertSame(TemplateStatus::Archived, $template->fresh()->status);

        $this->actingAs($admin)->delete(route('admin.templates.destroy', $template))
            ->assertRedirect(route('admin.templates.index'));
        $this->assertSoftDeleted('templates', ['id' => $template->id]);
    }

    public function test_template_validation_and_role_authorization(): void
    {
        $admin = User::factory()->create();
        $editor = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');
        $editor->assignRole('editor');

        $template = Template::create([
            'name' => 'Template Satu',
            'slug' => 'template-satu',
            'status' => TemplateStatus::Draft,
            'created_by' => $admin->id,
        ]);

        // Duplikat slug ditolak
        $this->actingAs($admin)->post(route('admin.templates.store'), [
            'name' => 'Template Dua',
            'slug' => 'template-satu',
        ])->assertSessionHasErrors(['slug']);

        // Status invalid ditolak
        $this->actingAs($admin)->put(route('admin.templates.update', $template), [
            'name' => 'Template Satu',
            'slug' => 'template-satu',
            'status' => 'invalid-status',
        ])->assertSessionHasErrors(['status']);

        // Editor memiliki permission template-delete (berhasil menghapus template)
        $this->actingAs($editor)->delete(route('admin.templates.destroy', $template))
            ->assertRedirect(route('admin.templates.index'));

        // Tenant user tidak punya akses admin templates (403)
        ['user' => $tenantUser, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($tenantUser, $tenant);
        $this->actingAs($tenantUser)->get(route('admin.templates.index'))->assertStatus(403);
    }
}

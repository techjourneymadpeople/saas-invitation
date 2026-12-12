<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TemplateBuilderTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_authorized_platform_staff_can_create_template_and_load_save_project_data(): void
    {
        config(['templates.enable_builder' => true]);

        $editor = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $editor->assignRole('editor');

        // Buat template baru
        $storeResponse = $this->actingAs($editor)->post(route('admin.templates.store'), [
            'name' => 'Template Emas Klasik',
            'category' => 'wedding',
            'is_premium' => true,
        ]);

        $template = Template::where('name', 'Template Emas Klasik')->first();
        $this->assertNotNull($template);
        $this->assertSame(TemplateStatus::Draft, $template->status);
        $storeResponse->assertRedirect(route('admin.templates.builder', $template));

        // Buka halaman builder GrapesJS
        $builderResponse = $this->actingAs($editor)->get(route('admin.templates.builder', $template));
        $builderResponse->assertStatus(200);
        $builderResponse->assertSee('Template Emas Klasik');
        $builderResponse->assertSee('360px');
        $builderResponse->assertSee('390px');
        $builderResponse->assertSee(route('admin.templates.builder.load', $template), false);
        $builderResponse->assertSee(route('admin.templates.builder.save', $template), false);
        $builderResponse->assertSee('data-csrf-token=', false);

        // Muat project_data awal
        $loadResponse = $this->actingAs($editor)->getJson(route('admin.templates.builder.load', $template));
        $loadResponse->assertStatus(200);
        $loadResponse->assertJsonPath('version', 1);
        $this->assertIsArray($loadResponse->json('data.pages'));

        // Simpan project_data baru
        $newProjectData = [
            'pages' => [
                ['component' => '<section><h1>{{couple.names}}</h1></section>'],
            ],
            'styles' => [
                ['selectors' => ['h1'], 'style' => ['color' => '#112233']],
            ],
        ];

        $saveResponse = $this->actingAs($editor)->postJson(route('admin.templates.builder.save', $template), [
            'data' => $newProjectData,
        ]);

        $saveResponse->assertStatus(200);
        $saveResponse->assertJsonPath('status', 'ok');
        $saveResponse->assertJsonPath('version', 1);

        // Muat ulang memastikan project_data tersimpan
        $reloadResponse = $this->actingAs($editor)->getJson(route('admin.templates.builder.load', $template));
        $reloadResponse->assertStatus(200);
        $reloadResponse->assertJsonPath('data.pages.0.component', '<section><h1>{{couple.names}}</h1></section>');

        // Jika versi saat ini sudah terbit, simpan membuat versi baru (tidak menimpa versi terbit)
        $template->latestVersion->update(['published_at' => now()]);

        $saveV2Response = $this->actingAs($editor)->postJson(route('admin.templates.builder.save', $template), [
            'data' => ['pages' => [['component' => '<section>v2</section>']]],
        ]);
        $saveV2Response->assertStatus(200);
        $saveV2Response->assertJsonPath('version', 2);
        $this->assertSame(2, $template->versions()->count());
    }

    public function test_builder_endpoints_require_authentication_authorization_and_valid_payload(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        $template = Template::create([
            'name' => 'Template Uji Otorisasi',
            'slug' => 'template-uji-otorisasi',
            'status' => TemplateStatus::Draft,
            'created_by' => $admin->id,
        ]);
        $template->versions()->create(['version' => 1, 'project_data' => ['pages' => []]]);

        // Guest dialihkan ke login
        $this->get(route('admin.templates.builder', $template))->assertRedirect('/login');
        $this->getJson(route('admin.templates.builder.load', $template))->assertStatus(401);
        $this->postJson(route('admin.templates.builder.save', $template), ['data' => ['pages' => []]])->assertStatus(401);

        // Tenant owner tidak punya akses builder platform (403)
        ['user' => $tenantUser, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($tenantUser, $tenant);

        $this->actingAs($tenantUser)->get(route('admin.templates.builder', $template))->assertStatus(403);
        $this->actingAs($tenantUser)->getJson(route('admin.templates.builder.load', $template))->assertStatus(403);
        $this->actingAs($tenantUser)->postJson(route('admin.templates.builder.save', $template), ['data' => ['pages' => []]])->assertStatus(403);

        // Validasi payload simpan gagal jika data kosong atau bukan array
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->unsetRelation('roles')->unsetRelation('permissions');

        $this->actingAs($admin)
            ->postJson(route('admin.templates.builder.save', $template), ['data' => 'invalid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data']);
    }
}

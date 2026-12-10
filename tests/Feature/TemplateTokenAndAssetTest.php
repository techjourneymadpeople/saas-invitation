<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\MediaFile;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplateTokenService;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TemplateTokenAndAssetTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_saving_template_extracts_tokens_from_text_and_attributes_into_fields(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('super-admin');

        $template = Template::create([
            'name' => 'Template Token',
            'slug' => 'template-token',
            'status' => TemplateStatus::Draft,
            'created_by' => $admin->id,
        ]);
        $version = $template->versions()->create(['version' => 1, 'project_data' => ['pages' => []]]);

        $html = '
            <section data-block="cover" data-title="{{couple.names}}" data-subtitle="{{event.title}}">
                <h1>{{couple.names}}</h1>
                <img src="{{couple.photo}}" alt="Foto">
                <p>{{invitation.story}}</p>
                <a href="{{event.map_url}}">Peta</a>
                <div data-target="{{event.starts_at}}"></div>
                <span>Kepada {{guest.name}}</span>
            </section>
        ';

        $response = $this->actingAs($admin)->postJson(route('admin.templates.builder.save', $template), [
            'data' => ['pages' => [['component' => $html]]],
            'html' => $html,
            'css' => '',
        ]);

        $response->assertStatus(200);

        $fields = collect($version->fresh()->fields)->keyBy('key');

        $this->assertCount(7, $fields);
        $this->assertSame('text', $fields['couple.names']['type']);
        $this->assertTrue($fields['couple.names']['required']);
        $this->assertSame('Nama Mempelai', $fields['couple.names']['label']);

        $this->assertSame('image', $fields['couple.photo']['type']);
        $this->assertSame('textarea', $fields['invitation.story']['type']);
        $this->assertFalse($fields['invitation.story']['required']);
        $this->assertSame('url', $fields['event.map_url']['type']);
        $this->assertSame('datetime', $fields['event.starts_at']['type']);
        $this->assertFalse($fields['guest.name']['required']);
    }

    public function test_token_replacement_escapes_customer_values_in_text_and_attributes(): void
    {
        $service = app(TemplateTokenService::class);

        $html = '<section data-title="{{couple.names}}"><h1>{{couple.names}}</h1><p>{{couple.missing}}</p></section>';
        $rendered = $service->replaceTokens($html, [
            'couple' => [
                'names' => 'Rina & <script>alert(1)</script> Budi',
            ],
        ]);

        $this->assertStringNotContainsString('<script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);
        $this->assertStringContainsString('<p></p>', $rendered);
    }

    public function test_asset_manager_uploads_webp_platform_assets_with_null_tenant_id_and_excludes_tenant_media(): void
    {
        Storage::fake('public');

        // Buat media milik tenant (tidak boleh muncul di Asset Manager platform)
        ['user' => $tenantUser, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($tenantUser, $tenant);
        MediaFile::create([
            'user_id' => $tenantUser->id,
            'tenant_id' => $tenant->id,
            'name' => 'Aset Rahasia Tenant',
            'file_name' => 'rahasia.webp',
            'disk' => 'public',
            'path' => 'media/rahasia.webp',
            'mime_type' => 'image/webp',
            'size' => 100,
            'size_bytes' => 100,
            'usage' => 'invitation',
        ]);

        // Tenant user ditolak akses ke endpoint Asset Manager platform (403)
        $this->actingAs($tenantUser)->getJson(route('admin.templates.assets.index'))->assertStatus(403);

        // Bersihkan konteks tenant sebelum bertindak sebagai admin platform
        app(TenantContext::class)->clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        // Admin platform mengunggah aset template
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $uploadResponse = $this->actingAs($admin)->postJson(route('admin.templates.assets.upload'), [
            'files' => [UploadedFile::fake()->image('ornamen-emas.png', 400, 400)],
        ]);

        $uploadResponse->assertStatus(201);
        $uploadResponse->assertJsonCount(1, 'data');
        $uploadResponse->assertJsonPath('data.0.type', 'image');

        $platformMedia = MediaFile::withoutGlobalScopes()->where('name', 'Ornamen Emas')->first();
        $this->assertNotNull($platformMedia);
        $this->assertNull($platformMedia->tenant_id);
        $this->assertSame('image/webp', $platformMedia->mime_type);
        $this->assertSame('platform_template', $platformMedia->usage);

        // Daftar aset platform hanya memuat aset dengan tenant_id = null
        $listResponse = $this->actingAs($admin)->getJson(route('admin.templates.assets.index'));
        $listResponse->assertStatus(200);
        $names = collect($listResponse->json('data'))->pluck('name')->all();
        $this->assertContains('Ornamen Emas', $names);
        $this->assertNotContains('Aset Rahasia Tenant', $names);
    }
}

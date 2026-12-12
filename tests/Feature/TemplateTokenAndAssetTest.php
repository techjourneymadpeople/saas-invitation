<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\MediaFile;
use App\Models\Template;
use App\Models\User;
use App\Services\MediaService;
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

        $tokenService = app(TemplateTokenService::class);
        $extracted = $tokenService->extractFields($html);
        $fields = collect($extracted)->keyBy('key');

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

    public function test_media_service_stores_webp_platform_assets_with_null_tenant_id(): void
    {
        Storage::fake('public');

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

        app(TenantContext::class)->clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $mediaService = app(MediaService::class);
        $platformMedia = $mediaService->processAndStore(
            UploadedFile::fake()->image('ornamen-emas.png', 400, 400),
            null,
            'Ornamen Emas',
            'platform_template'
        );

        $this->assertNotNull($platformMedia);
        $this->assertNull($platformMedia->tenant_id);
        $this->assertSame('image/webp', $platformMedia->mime_type);
        $this->assertSame('platform_template', $platformMedia->usage);

        $this->assertDatabaseHas('media_files', ['alt_text' => 'Ornamen Emas', 'tenant_id' => null]);
        $this->assertDatabaseHas('media_files', ['name' => 'Aset Rahasia Tenant', 'tenant_id' => $tenant->id]);
    }
}

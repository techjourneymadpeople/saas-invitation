<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\MediaFile;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantIsolationContextTest extends TestCase
{
    public function test_guest_is_redirected_and_user_without_tenant_gets_403(): void
    {
        $this->get('/app/dashboard')->assertRedirect('/login');

        $userWithoutTenant = User::factory()->create();
        $this->actingAs($userWithoutTenant)->get('/app/dashboard')->assertStatus(403);
    }

    public function test_set_tenant_context_verifies_membership_and_renders_app_dashboard(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownTenant = Tenant::create([
            'name' => 'Workspace Milik Sendiri',
            'slug' => 'workspace-sendiri',
            'type' => TenantType::Personal,
            'owner_id' => $user->id,
            'status' => TenantStatus::Active,
        ]);
        $ownTenant->users()->attach($user->id);

        $foreignTenant = Tenant::create([
            'name' => 'Workspace Orang Lain',
            'slug' => 'workspace-asing',
            'type' => TenantType::Wo,
            'owner_id' => $otherUser->id,
            'status' => TenantStatus::Active,
        ]);
        $foreignTenant->users()->attach($otherUser->id);

        // Simulasikan current_tenant_id menunjuk ke tenant asing (IDOR)
        $user->forceFill(['current_tenant_id' => $foreignTenant->id])->save();

        $response = $this->actingAs($user)->get('/app/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Workspace Milik Sendiri');
        $response->assertDontSee('Workspace Orang Lain');
        $response->assertSee(route('app.media.api'), false);

        // current_tenant_id dikoreksi ke tenant yang sah
        $this->assertSame($ownTenant->id, $user->fresh()->current_tenant_id);
        $this->assertSame($ownTenant->id, app(PermissionRegistrar::class)->getPermissionsTeamId());
    }

    public function test_user_can_switch_to_owned_tenant_and_cannot_switch_to_foreign_tenant(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();

        $tenantA = Tenant::create([
            'name' => 'Tenant Alpha',
            'slug' => 'tenant-alpha',
            'type' => TenantType::Personal,
            'owner_id' => $user->id,
            'status' => TenantStatus::Active,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Tenant Beta',
            'slug' => 'tenant-beta',
            'type' => TenantType::Wo,
            'owner_id' => $user->id,
            'status' => TenantStatus::Active,
        ]);
        $tenantC = Tenant::create([
            'name' => 'Tenant Charlie',
            'slug' => 'tenant-charlie',
            'type' => TenantType::Reseller,
            'owner_id' => $stranger->id,
            'status' => TenantStatus::Active,
        ]);

        $tenantA->users()->attach($user->id);
        $tenantB->users()->attach($user->id);
        $tenantC->users()->attach($stranger->id);
        $user->forceFill(['current_tenant_id' => $tenantA->id])->save();

        // Pindah ke Tenant Beta berhasil
        $this->actingAs($user)
            ->post('/app/tenants/switch', ['tenant_id' => $tenantB->id])
            ->assertRedirect(route('app.dashboard'));

        $this->assertSame($tenantB->id, $user->fresh()->current_tenant_id);

        // Pindah ke Tenant Charlie (bukan anggota) ditolak 403
        $this->actingAs($user)
            ->post('/app/tenants/switch', ['tenant_id' => $tenantC->id])
            ->assertStatus(403);

        $this->assertSame($tenantB->id, $user->fresh()->current_tenant_id);

        // Validasi input tidak valid ditolak
        $this->actingAs($user)
            ->post('/app/tenants/switch', ['tenant_id' => 999999])
            ->assertSessionHasErrors(['tenant_id']);
    }

    public function test_media_files_and_media_picker_api_are_isolated_per_tenant(): void
    {
        Storage::fake('public');

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $tenantA = Tenant::create([
            'name' => 'Media Tenant A',
            'slug' => 'media-tenant-a',
            'type' => TenantType::Personal,
            'owner_id' => $userA->id,
            'status' => TenantStatus::Active,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Media Tenant B',
            'slug' => 'media-tenant-b',
            'type' => TenantType::Personal,
            'owner_id' => $userB->id,
            'status' => TenantStatus::Active,
        ]);

        $tenantA->users()->attach($userA->id);
        $tenantB->users()->attach($userB->id);
        $userA->forceFill(['current_tenant_id' => $tenantA->id])->save();
        $userB->forceFill(['current_tenant_id' => $tenantB->id])->save();

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenantA->id);
        $userA->assignRole('tenant-owner');
        $registrar->setPermissionsTeamId($tenantB->id);
        $userB->assignRole('tenant-owner');
        $registrar->setPermissionsTeamId(0);

        // Media platform (tenant_id = null)
        MediaFile::create([
            'user_id' => $userA->id,
            'tenant_id' => null,
            'name' => 'Platform Asset',
            'file_name' => 'platform.webp',
            'disk' => 'public',
            'path' => 'media/platform.webp',
            'mime_type' => 'image/webp',
            'size' => 1024,
            'size_bytes' => 1024,
            'usage' => 'platform',
        ]);

        // Upload lewat endpoint /app/media sebagai Tenant A
        $uploadResponse = $this->actingAs($userA)->postJson('/app/media', [
            'file' => UploadedFile::fake()->image('foto-a.png', 400, 300),
            'usage' => 'invitation',
        ]);

        $uploadResponse->assertStatus(201);
        $uploadResponse->assertJsonPath('media.tenant_id', $tenantA->id);
        $uploadResponse->assertJsonPath('media.usage', 'invitation');
        $this->assertGreaterThan(0, $uploadResponse->json('media.size_bytes'));

        // Upload sebagai Tenant B
        $this->actingAs($userB)->postJson('/app/media', [
            'file' => UploadedFile::fake()->image('foto-b.png', 400, 300),
            'usage' => 'gallery',
        ])->assertStatus(201);

        // Media picker API untuk Tenant A hanya melihat media milik Tenant A
        $apiA = $this->actingAs($userA)->getJson('/app/media/api');
        $apiA->assertStatus(200);
        $namesA = collect($apiA->json('data'))->pluck('name')->all();
        $this->assertContains('Foto A', $namesA);
        $this->assertNotContains('Foto B', $namesA);
        $this->assertNotContains('Platform Asset', $namesA);
    }

    public function test_activity_log_records_tenant_id_in_properties(): void
    {
        $user = User::factory()->create();
        $tenant = Tenant::create([
            'name' => 'Tenant Log',
            'slug' => 'tenant-log',
            'type' => TenantType::Personal,
            'owner_id' => $user->id,
            'status' => TenantStatus::Active,
        ]);
        $tenant->users()->attach($user->id);

        app(TenantContext::class)->set($tenant);

        activity('tenant-action')
            ->causedBy($user)
            ->log('Menguji pencatatan tenant_id di activity log');

        app(TenantContext::class)->clear();

        $activity = Activity::where('log_name', 'tenant-action')->latest('id')->first();
        $this->assertNotNull($activity);
        $this->assertSame($tenant->id, $activity->getExtraProperty('tenant_id'));
    }
}

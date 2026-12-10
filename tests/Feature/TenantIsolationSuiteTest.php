<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Models\MediaFile;
use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TenantIsolationSuiteTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_tenant_a_cannot_view_tenant_b_via_ui_route_or_direct_current_tenant_manipulation(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser(
            ['email' => 'owner-a@example.com'],
            ['name' => 'Workspace Alpha', 'slug' => 'workspace-alpha'],
        );

        ['tenant' => $tenantB] = $this->createTenantWithUser(
            ['email' => 'owner-b@example.com'],
            ['name' => 'Workspace Beta', 'slug' => 'workspace-beta'],
        );

        // Tenant A hanya melihat workspace miliknya di /app/dashboard
        $response = $this->actingAs($userA)->get('/app/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Workspace Alpha');
        $response->assertDontSee('Workspace Beta');

        // Simulasi IDOR: ubah current_tenant_id langsung ke milik Tenant B
        $userA->forceFill(['current_tenant_id' => $tenantB->id])->save();

        $idorResponse = $this->actingAs($userA)->get('/app/dashboard');
        $idorResponse->assertStatus(200);
        $idorResponse->assertSee('Workspace Alpha');
        $idorResponse->assertDontSee('Workspace Beta');
        $this->assertSame($tenantA->id, $userA->fresh()->current_tenant_id);
    }

    public function test_tenant_a_cannot_view_tenant_b_media_via_api_or_search(): void
    {
        Storage::fake('public');

        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser(
            ['email' => 'media-a@example.com'],
            ['name' => 'Media Alpha', 'slug' => 'media-alpha'],
        );

        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser(
            ['email' => 'media-b@example.com'],
            ['name' => 'Media Beta', 'slug' => 'media-beta'],
        );

        // Unggah media di masing-masing tenant
        $this->actingAsTenant($userA, $tenantA)
            ->postJson('/app/media', ['file' => UploadedFile::fake()->image('rahasia-alpha.png', 200, 200)])
            ->assertStatus(201);

        $this->actingAsTenant($userB, $tenantB)
            ->postJson('/app/media', ['file' => UploadedFile::fake()->image('rahasia-beta.png', 200, 200)])
            ->assertStatus(201);

        // Tenant A memanggil API media dan mencari nama file milik Tenant B
        $listResponse = $this->actingAsTenant($userA, $tenantA)->getJson('/app/media/api?search=rahasia');
        $listResponse->assertStatus(200);

        $names = collect($listResponse->json('data'))->pluck('name')->all();
        $this->assertContains('Rahasia Alpha', $names);
        $this->assertNotContains('Rahasia Beta', $names);
    }

    public function test_tenant_a_cannot_switch_to_tenant_b_or_suspended_tenant(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser(
            ['email' => 'switch-a@example.com'],
            ['name' => 'Switch Alpha', 'slug' => 'switch-alpha'],
        );

        ['tenant' => $tenantB] = $this->createTenantWithUser(
            ['email' => 'switch-b@example.com'],
            ['name' => 'Switch Beta', 'slug' => 'switch-beta'],
        );

        // Buat tenant suspended yang sebenarnya diikuti oleh userA
        $suspendedTenant = Tenant::create([
            'name' => 'Suspended Tenant',
            'slug' => 'suspended-tenant',
            'owner_id' => $userA->id,
            'status' => TenantStatus::Suspended,
        ]);
        $this->attachUserToTenant($userA, $suspendedTenant, 'tenant-owner');

        // Percobaan pindah ke Tenant B via endpoint switch ditolak 403
        $this->actingAs($userA)
            ->post('/app/tenants/switch', ['tenant_id' => $tenantB->id])
            ->assertStatus(403);

        // Percobaan pindah ke tenant yang statusnya suspended juga ditolak 403
        $this->actingAs($userA)
            ->post('/app/tenants/switch', ['tenant_id' => $suspendedTenant->id])
            ->assertStatus(403);

        $this->assertSame($tenantA->id, $userA->fresh()->current_tenant_id);
    }

    public function test_tenant_a_cannot_read_update_or_delete_tenant_b_records_via_orm_scope(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser(
            ['email' => 'orm-a@example.com'],
            ['name' => 'ORM Alpha', 'slug' => 'orm-alpha'],
        );

        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser(
            ['email' => 'orm-b@example.com'],
            ['name' => 'ORM Beta', 'slug' => 'orm-beta'],
        );

        // Buat media milik Tenant B
        $this->actingAsTenant($userB, $tenantB);
        $mediaB = MediaFile::create([
            'user_id' => $userB->id,
            'name' => 'Dokumen Rahasia B',
            'file_name' => 'rahasia-b.webp',
            'disk' => 'public',
            'path' => 'media/rahasia-b.webp',
            'mime_type' => 'image/webp',
            'size' => 512,
            'size_bytes' => 512,
            'usage' => 'invitation',
        ]);

        // Beralih ke konteks Tenant A
        $this->actingAsTenant($userA, $tenantA);

        // Tenant A tidak dapat membaca, mengubah, atau menghapus record milik Tenant B
        $this->assertNull(MediaFile::find($mediaB->id));
        $this->assertSame(0, MediaFile::whereKey($mediaB->id)->update(['name' => 'Diubah A']));
        $this->assertSame(0, MediaFile::whereKey($mediaB->id)->delete());

        // Pastikan record Tenant B tetap utuh saat dilihat dari konteks Tenant B
        $this->actingAsTenant($userB, $tenantB);
        $freshMediaB = MediaFile::find($mediaB->id);
        $this->assertNotNull($freshMediaB);
        $this->assertSame('Dokumen Rahasia B', $freshMediaB->name);
    }
}

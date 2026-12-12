<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplatePackSyncService;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TokenizedPreviewAndImpersonationTest extends TestCase
{
    use CreatesTenantUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_flexible_tokenized_preview_allows_draft_viewing_and_revocation(): void
    {
        app(TemplatePackSyncService::class)->sync();
        $template = Template::where('slug', 'classic-gold')->firstOrFail();

        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();

        $event = Event::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pernikahan Sari & Andi',
            'type' => EventType::Wedding,
            'slug' => 'sari-andi-draft',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        $invitation = Invitation::create([
            'tenant_id' => $tenant->id,
            'event_id' => $event->id,
            'template_version_id' => $template->current_version_id,
            'title' => 'Undangan Sari & Andi',
            'slug' => 'sari-andi-preview',
            'content' => ['couple' => ['names' => 'Sari & Andi']],
            'is_published' => false,
        ]);

        // Generate token berlaku 7 hari
        $this->actingAs($owner)
            ->post(route('app.events.invitation.preview-token', $event), [
                'expires_in_days' => 7,
            ])
            ->assertRedirect(route('app.events.show', $event));

        $invitation->refresh();
        $this->assertNotNull($invitation->preview_token);
        $this->assertNotNull($invitation->preview_expires_at);

        // Rute publik utama tetap 404 karena belum publish
        $this->get('/'.$invitation->slug)->assertStatus(404);

        // Rute preview bertoken tampil dengan banner & X-Robots-Tag noindex
        $previewResponse = $this->get(route('public.invitation.preview', [
            'slug' => $invitation->slug,
            'token' => $invitation->preview_token,
        ]));

        $previewResponse->assertStatus(200)
            ->assertSee('Mode Pratinjau Bertoken')
            ->assertSee('Sari & Andi')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Token salah ditolak
        $this->get(route('public.invitation.preview', [
            'slug' => $invitation->slug,
            'token' => 'invalid-token',
        ]))->assertStatus(404);

        // Cabut token -> tautan lama langsung tidak valid
        $this->actingAs($owner)
            ->delete(route('app.events.invitation.preview-token.revoke', $event))
            ->assertRedirect(route('app.events.show', $event));

        $this->get(route('public.invitation.preview', [
            'slug' => $invitation->slug,
            'token' => $invitation->preview_token,
        ]))->assertStatus(404);
    }

    public function test_platform_staff_can_impersonate_tenant_create_event_and_record_audit_log(): void
    {
        ['tenant' => $tenant] = $this->createTenantWithUser([], ['name' => 'Klien Terima Beres']);

        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        // Editor atau user biasa tidak boleh impersonasi
        $editor = User::factory()->create();
        $editor->assignRole('editor');
        $this->actingAs($editor)
            ->post(route('admin.tenants.impersonate', $tenant))
            ->assertStatus(403);

        // Admin masuk workspace klien
        $this->actingAs($admin)
            ->post(route('admin.tenants.impersonate', $tenant))
            ->assertRedirect(route('app.dashboard'));

        $this->actingAs($admin)
            ->get(route('app.dashboard'))
            ->assertStatus(200)
            ->assertSee('Mode Staf Platform')
            ->assertSee('Klien Terima Beres');

        // Staf membuat acara atas nama tenant klien
        $this->actingAs($admin)
            ->post(route('app.events.store'), [
                'name' => 'Acara Terima Beres',
                'type' => EventType::Wedding->value,
                'timezone' => 'Asia/Jakarta',
                'status' => EventStatus::Draft->value,
            ])
            ->assertRedirect();

        $createdEvent = Event::withoutGlobalScopes()->where('name', 'Acara Terima Beres')->first();
        $this->assertNotNull($createdEvent);
        $this->assertSame($tenant->id, $createdEvent->tenant_id);

        // Audit log mencatat impersonation started dan event created dengan impersonator_id
        $startLog = Activity::where('log_name', 'impersonation')
            ->where('causer_id', $admin->id)
            ->first();
        $this->assertNotNull($startLog);
        $this->assertSame($tenant->id, $startLog->properties['tenant_id'] ?? null);
        $this->assertSame($admin->id, $startLog->properties['impersonator_id'] ?? null);

        $eventLog = Activity::where('subject_type', Event::class)
            ->where('subject_id', $createdEvent->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($eventLog);
        $this->assertSame($tenant->id, $eventLog->properties['tenant_id'] ?? null);
        $this->assertSame($admin->id, $eventLog->properties['impersonator_id'] ?? null);

        // Keluar mode impersonasi
        $this->actingAs($admin)
            ->post(route('app.impersonation.stop'))
            ->assertRedirect(route('admin.tenants.index'));

        $this->assertNull(session('impersonator_id'));
        $this->assertNull(session('impersonated_tenant_id'));
    }
}

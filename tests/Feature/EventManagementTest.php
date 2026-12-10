<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Invitation;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_tenant_owner_can_crud_event_sessions_and_single_invitation(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();

        // Index & Create
        $this->actingAsTenant($user, $tenant)->get('/app/events')->assertStatus(200);
        $this->actingAsTenant($user, $tenant)->get('/app/events/create')->assertStatus(200);

        // Store Event (+ auto-create 1 primary invitation)
        $storeResponse = $this->actingAsTenant($user, $tenant)->post('/app/events', [
            'name' => 'Pernikahan Rina & Budi',
            'type' => EventType::Wedding->value,
            'slug' => 'rina-budi-2026',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => '2026-12-20 08:00:00',
            'ends_at' => '2026-12-20 14:00:00',
            'status' => EventStatus::Draft->value,
        ]);

        $event = Event::where('slug', 'rina-budi-2026')->first();
        $this->assertNotNull($event);
        $this->assertSame($tenant->id, $event->tenant_id);
        $storeResponse->assertRedirect(route('app.events.show', $event));

        $this->assertNotNull($event->primaryInvitation);
        $this->assertSame('classic-gold', $event->primaryInvitation->content['theme'] ?? null);

        // Show & Edit
        $this->actingAsTenant($user, $tenant)->get(route('app.events.show', $event))
            ->assertStatus(200)
            ->assertSee('Pernikahan Rina & Budi');

        $this->actingAsTenant($user, $tenant)->get(route('app.events.edit', $event))->assertStatus(200);

        // Update Event
        $this->actingAsTenant($user, $tenant)->put(route('app.events.update', $event), [
            'name' => 'Resepsi Rina & Budi',
            'type' => EventType::Wedding->value,
            'slug' => 'rina-budi-2026',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => '2026-12-20 08:00:00',
            'ends_at' => '2026-12-20 16:00:00',
            'status' => EventStatus::Published->value,
        ])->assertRedirect(route('app.events.show', $event));

        $this->assertSame('Resepsi Rina & Budi', $event->fresh()->name);

        // Store & Delete Session
        $this->actingAsTenant($user, $tenant)->post(route('app.events.sessions.store', $event), [
            'title' => 'Akad Nikah',
            'starts_at' => '2026-12-20 08:00:00',
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. Merdeka No. 1',
            'lat' => -6.200000,
            'lng' => 106.816666,
            'livestream_url' => 'https://youtube.com/watch?v=test',
            'sort' => 1,
        ])->assertRedirect(route('app.events.show', $event));

        $session = $event->sessions()->first();
        $this->assertNotNull($session);
        $this->assertSame('Akad Nikah', $session->title);

        // Update Invitation (tema sementara + publish)
        $this->actingAsTenant($user, $tenant)->put(route('app.events.invitation.update', $event), [
            'title' => 'Undangan Rina & Budi',
            'slug' => 'undangan-rina-budi',
            'theme' => 'minimalist-sage',
            'host_names' => 'Rina & Budi',
            'greeting' => 'Mohon doa restu.',
            'is_published' => '1',
        ])->assertRedirect(route('app.events.show', $event));

        $invitation = $event->primaryInvitation()->first();
        $this->assertSame('Undangan Rina & Budi', $invitation->title);
        $this->assertSame('minimalist-sage', $invitation->content['theme']);
        $this->assertTrue($invitation->is_published);

        // Skema mendukung banyak undangan per acara
        $secondInvitation = $event->invitations()->create([
            'title' => 'Undangan VIP Rina & Budi',
            'slug' => 'vip-rina-budi',
            'content' => ['theme' => 'islamic-emerald'],
            'is_published' => false,
        ]);
        $this->assertSame(2, $event->invitations()->count());
        $this->assertNotNull($secondInvitation->id);

        // Delete Session & Event
        $this->actingAsTenant($user, $tenant)
            ->delete(route('app.events.sessions.destroy', [$event, $session]))
            ->assertRedirect(route('app.events.show', $event));
        $this->assertDatabaseMissing('event_sessions', ['id' => $session->id]);

        $this->actingAsTenant($user, $tenant)
            ->delete(route('app.events.destroy', $event))
            ->assertRedirect(route('app.events.index'));
        $this->assertSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_global_unique_slugs_validation_and_role_authorization(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        // Tenant A membuat acara dan undangan
        $this->actingAsTenant($userA, $tenantA)->post('/app/events', [
            'name' => 'Acara A',
            'type' => EventType::Wedding->value,
            'slug' => 'slug-unik-global',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect();

        // Tenant B tidak boleh memakai slug acara yang sama (unik global)
        $this->actingAsTenant($userB, $tenantB)->post('/app/events', [
            'name' => 'Acara B',
            'type' => EventType::Wedding->value,
            'slug' => 'slug-unik-global',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertSessionHasErrors(['slug']);

        // Validasi tanggal & tema tidak valid
        $this->actingAsTenant($userB, $tenantB)->post('/app/events', [
            'name' => 'Acara B Valid',
            'type' => EventType::Corporate->value,
            'slug' => 'acara-b-valid',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => '2026-12-20 12:00:00',
            'ends_at' => '2026-12-20 10:00:00',
            'status' => EventStatus::Draft->value,
        ])->assertSessionHasErrors(['ends_at']);

        // Buat acara B yang valid
        $this->actingAsTenant($userB, $tenantB)->post('/app/events', [
            'name' => 'Acara B Valid',
            'type' => EventType::Corporate->value,
            'slug' => 'acara-b-valid',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect();

        $eventB = Event::where('slug', 'acara-b-valid')->first();
        $invitationA = Invitation::withoutGlobalScopes()->where('slug', 'slug-unik-global')->first();
        $this->assertNotNull($invitationA);

        // Tenant B tidak boleh memakai slug undangan milik Tenant A
        $this->actingAsTenant($userB, $tenantB)->put(route('app.events.invitation.update', $eventB), [
            'title' => 'Undangan B',
            'slug' => $invitationA->slug,
            'theme' => 'classic-gold',
        ])->assertSessionHasErrors(['slug']);

        // Checkin operator tidak punya izin membuat acara (403)
        ['user' => $operator, 'tenant' => $tenantC] = $this->createTenantWithUser([], [], 'checkin-operator');
        $this->actingAsTenant($operator, $tenantC)->get('/app/events/create')->assertStatus(403);
    }

    public function test_tenant_a_cannot_access_modify_or_delete_tenant_b_events_sessions_or_invitations(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara Rahasia B',
            'type' => EventType::Wedding,
            'slug' => 'acara-rahasia-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $sessionB = $eventB->sessions()->create([
            'title' => 'Sesi B',
            'starts_at' => '2026-12-25 09:00:00',
            'venue_name' => 'Gedung B',
            'sort' => 1,
        ]);
        $eventB->invitations()->create([
            'title' => 'Undangan B',
            'slug' => 'undangan-rahasia-b',
            'content' => ['theme' => 'classic-gold'],
            'is_published' => false,
        ]);

        // Tenant A mencoba akses URL langsung (IDOR) ke resource milik Tenant B
        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.show', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.edit', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->put(route('app.events.update', $eventB), [
                'name' => 'Dibajak A',
                'type' => EventType::Wedding->value,
                'slug' => 'acara-rahasia-b',
                'timezone' => 'Asia/Jakarta',
                'status' => EventStatus::Draft->value,
            ])
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->delete(route('app.events.destroy', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.events.sessions.store', $eventB), [
                'title' => 'Sesi Palsu',
                'starts_at' => '2026-12-25 10:00:00',
                'venue_name' => 'Gedung Palsu',
            ])
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->delete(route('app.events.sessions.destroy', [$eventB, $sessionB]))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->put(route('app.events.invitation.update', $eventB), [
                'title' => 'Undangan Dibajak',
                'slug' => 'undangan-rahasia-b',
                'theme' => 'classic-gold',
            ])
            ->assertStatus(404);

        // Pastikan data Tenant B tetap utuh
        $this->actingAsTenant($userB, $tenantB);
        $this->assertSame('Acara Rahasia B', $eventB->fresh()->name);
        $this->assertDatabaseHas('event_sessions', ['id' => $sessionB->id]);
    }
}

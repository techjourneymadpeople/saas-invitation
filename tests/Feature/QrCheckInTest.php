<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\SubscriptionStatus;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\User;
use App\Services\GuestQrService;
use Database\Seeders\TemplateSampleSeeder;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class QrCheckInTest extends TestCase
{
    use CreatesTenantUsers;

    private function enablePersonalPlan(int $tenantId): void
    {
        $personal = Plan::where('slug', 'personal')->firstOrFail();
        Subscription::create([
            'tenant_id' => $tenantId,
            'plan_id' => $personal->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);
    }

    public function test_qr_ticket_renders_only_for_valid_guest_and_downloads_work(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);
        $this->enablePersonalPlan($tenant->id);

        $event = Event::create([
            'name' => 'Pernikahan QR Test',
            'type' => EventType::Wedding,
            'slug' => 'event-qr-ticket',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(5),
            'status' => EventStatus::Published,
        ]);

        $invitation = $event->invitations()->create([
            'title' => 'Undangan QR',
            'slug' => 'undangan-qr-ticket',
            'template_version_id' => $template->current_version_id,
            'content' => [
                'couple' => ['names' => 'Rina & Budi'],
                'event' => ['title' => 'Resepsi', 'starts_at' => now()->addDays(5)->toIso8601String(), 'location' => 'Jakarta'],
            ],
            'is_published' => true,
        ]);

        $guest = $event->guests()->create([
            'name' => 'Bapak Ahmad',
            'phone' => '081234567890',
            'pax' => 2,
        ]);

        // Payload format v1.<kode>.<hmac> tanpa nama/telepon
        $payload = app(GuestQrService::class)->makePayload($guest);
        $this->assertStringStartsWith('v1.'.$guest->code.'.', $payload);
        $this->assertStringNotContainsString('Ahmad', $payload);
        $this->assertStringNotContainsString('081234567890', $payload);

        // Tanpa ?to=kode -> tidak ada blok Tiket QR
        $this->get('/undangan-qr-ticket')
            ->assertOk()
            ->assertDontSee('data-block="qr-ticket"', false);

        // Dengan ?to=kode valid -> blok Tiket QR + SVG tampil
        $this->get('/undangan-qr-ticket?to='.$guest->code)
            ->assertOk()
            ->assertSee('data-block="qr-ticket"', false)
            ->assertSee('<svg', false)
            ->assertSee('Bapak Ahmad');

        // Download PNG & PDF QR per tamu di /app
        $this->actingAsTenant($owner, $tenant)
            ->get(route('app.events.guests.qr.png', [$event, $guest]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $pdf = $this->actingAsTenant($owner, $tenant)
            ->get(route('app.events.guests.qr.pdf', [$event, $guest]))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_checkin_respects_plan_quota_and_handles_success_duplicate_fake_and_foreign_qr(): void
    {
        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);

        $event = Event::create([
            'name' => 'Acara CheckIn',
            'type' => EventType::Wedding,
            'slug' => 'acara-checkin-test',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $session = $event->sessions()->create([
            'title' => 'Resepsi',
            'starts_at' => now()->addDay(),
            'venue_name' => 'Ballroom',
            'sort' => 1,
        ]);
        $guest = $event->guests()->create([
            'name' => 'Dewi Sartika',
            'phone' => '081299998888',
            'email' => 'dewi@example.com',
            'pax' => 2,
        ]);

        $otherEvent = Event::create([
            'name' => 'Acara Lain',
            'type' => EventType::Wedding,
            'slug' => 'acara-lain-checkin',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $otherGuest = $otherEvent->guests()->create(['name' => 'Tamu Lain', 'pax' => 1]);

        // 1. Paket Gratis (starter-free) ditolak
        $this->get(route('app.events.checkin.index', $event))
            ->assertRedirect(route('app.events.show', $event));

        $qrService = app(GuestQrService::class);
        $validPayload = $qrService->makePayload($guest);

        $this->postJson(route('app.events.checkin.scan', $event), [
            'event_session_id' => $session->id,
            'method' => 'qr',
            'qr_payload' => $validPayload,
            'client_uuid' => Str::uuid()->toString(),
        ])->assertForbidden();

        // 2. Aktifkan paket Personal (qr_checkin = true)
        $this->enablePersonalPlan($tenant->id);

        // Check-in sukses
        $this->postJson(route('app.events.checkin.scan', $event), [
            'event_session_id' => $session->id,
            'method' => 'qr',
            'qr_payload' => $validPayload,
            'client_uuid' => Str::uuid()->toString(),
            'device_label' => 'HP Pintu Utama',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('guest.name', 'Dewi Sartika');

        // Scan duplikat pada sesi yang sama -> 409 kuning
        $this->postJson(route('app.events.checkin.scan', $event), [
            'event_session_id' => $session->id,
            'method' => 'qr',
            'qr_payload' => $validPayload,
            'client_uuid' => Str::uuid()->toString(),
        ])->assertStatus(409)
            ->assertJsonPath('status', 'duplicate');

        // Kode palsu / HMAC salah -> 422 merah
        $this->postJson(route('app.events.checkin.scan', $event), [
            'event_session_id' => $session->id,
            'method' => 'qr',
            'qr_payload' => 'v1.'.$guest->code.'.tampered_hmac',
            'client_uuid' => Str::uuid()->toString(),
        ])->assertStatus(422)
            ->assertJsonPath('status', 'invalid');

        // Tamu acara lain -> 422 merah
        $this->postJson(route('app.events.checkin.scan', $event), [
            'event_session_id' => $session->id,
            'method' => 'qr',
            'qr_payload' => $qrService->makePayload($otherGuest),
            'client_uuid' => Str::uuid()->toString(),
        ])->assertStatus(422)
            ->assertJsonPath('status', 'invalid');

        // Roster tidak mengandung telepon atau email
        $rosterResponse = $this->getJson(route('app.events.checkin.roster', $event))
            ->assertOk()
            ->assertJsonCount(1, 'guests');
        $this->assertArrayNotHasKey('phone', $rosterResponse->json('guests.0'));
        $this->assertArrayNotHasKey('email', $rosterResponse->json('guests.0'));

        // Pencarian manual & dasbor + ekspor Excel
        $this->getJson(route('app.events.checkin.search', ['event' => $event, 'q' => '08129999']))
            ->assertOk()
            ->assertJsonCount(1, 'guests');

        $this->getJson(route('app.events.checkin.dashboard', $event))
            ->assertOk()
            ->assertJsonPath('sessions.0.present_guests', 1);

        $this->get(route('app.events.checkin.export', $event))
            ->assertOk();
    }

    public function test_offline_sync_is_idempotent_resolves_earliest_timestamp_and_cancel_enforces_2_min_window(): void
    {
        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);
        $this->enablePersonalPlan($tenant->id);

        $event = Event::create([
            'name' => 'Acara Offline Sync',
            'type' => EventType::Wedding,
            'slug' => 'acara-offline-sync',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $session = $event->sessions()->create([
            'title' => 'Akad',
            'starts_at' => now()->addDay(),
            'venue_name' => 'Masjid',
            'sort' => 1,
        ]);
        $guest = $event->guests()->create(['name' => 'Rudi Hartono', 'pax' => 2]);

        $qrPayload = app(GuestQrService::class)->makePayload($guest);
        $uuidEarly = Str::uuid()->toString();
        $uuidLate = Str::uuid()->toString();
        $earlyTime = now()->subMinutes(10)->toIso8601String();
        $lateTime = now()->subMinutes(5)->toIso8601String();

        // Device 2 sinkronisasi duluan dengan timestamp lebih lambat
        $this->postJson(route('app.events.checkin.sync', $event), [
            'scans' => [[
                'client_uuid' => $uuidLate,
                'event_session_id' => $session->id,
                'method' => 'qr',
                'qr_payload' => $qrPayload,
                'pax_in' => 2,
                'checked_at' => $lateTime,
                'device_label' => 'Device B',
            ]],
        ])->assertOk()->assertJsonPath('summary.synced', 1);

        // Device 1 menyusul sinkronisasi dengan timestamp lebih awal -> menang
        $this->postJson(route('app.events.checkin.sync', $event), [
            'scans' => [[
                'client_uuid' => $uuidEarly,
                'event_session_id' => $session->id,
                'method' => 'qr',
                'qr_payload' => $qrPayload,
                'pax_in' => 2,
                'checked_at' => $earlyTime,
                'device_label' => 'Device A',
            ]],
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'success')
            ->assertJsonPath('results.0.resolved_conflict', true);

        $checkIn = CheckIn::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('Device A', $checkIn->device_label);

        // Replay client_uuid yang sama tidak membuat baris baru
        $this->postJson(route('app.events.checkin.sync', $event), [
            'scans' => [[
                'client_uuid' => $uuidEarly,
                'event_session_id' => $session->id,
                'method' => 'qr',
                'qr_payload' => $qrPayload,
                'pax_in' => 2,
                'checked_at' => $earlyTime,
            ]],
        ])->assertOk()->assertJsonPath('results.0.idempotent', true);

        $this->assertSame(1, CheckIn::where('event_id', $event->id)->count());

        // Lewat 2 menit -> pembatalan ditolak
        $checkIn->forceFill(['received_at' => now()->subMinutes(3)])->save();
        $this->postJson(route('app.events.checkin.cancel', [$event, $checkIn]), [
            'reason' => 'Salah scan tamu',
        ])->assertStatus(422);

        // Masih dalam 2 menit -> pembatalan berhasil & tercatat di activity log
        $checkIn->forceFill(['received_at' => now()->subSeconds(30)])->save();
        $this->postJson(route('app.events.checkin.cancel', [$event, $checkIn]), [
            'reason' => 'Salah scan tamu',
        ])->assertOk();

        $this->assertDatabaseMissing('check_ins', ['id' => $checkIn->id]);
        $this->assertTrue(
            Activity::where('log_name', 'check_ins')
                ->where('subject_id', $event->id)
                ->where('description', 'like', '%Salah scan tamu%')
                ->exists()
        );
    }

    public function test_operator_assignment_and_tenant_isolation_are_enforced(): void
    {
        ['user' => $ownerA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        $this->actingAsTenant($ownerA, $tenantA);
        $this->enablePersonalPlan($tenantA->id);

        $eventA = Event::create([
            'name' => 'Acara Operator A',
            'type' => EventType::Wedding,
            'slug' => 'acara-op-a',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $sessionA = $eventA->sessions()->create([
            'title' => 'Sesi 1',
            'starts_at' => now()->addDay(),
            'venue_name' => 'Aula',
            'sort' => 1,
        ]);
        $guestA = $eventA->guests()->create(['name' => 'Tamu A', 'pax' => 1]);

        // Operator di tenant A yang belum ditugaskan ke $eventA
        $operator = User::factory()->create();
        $tenantA->users()->attach($operator->id);
        $operator->forceFill(['current_tenant_id' => $tenantA->id])->save();
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantA->id);
        $operator->assignRole('checkin-operator');

        // Belum ditugaskan -> 403
        $this->actingAsTenant($operator, $tenantA)
            ->get(route('app.events.checkin.index', $eventA))
            ->assertForbidden();

        // Tugaskan operator ke acara A
        $this->actingAsTenant($ownerA, $tenantA)
            ->post(route('app.events.checkin.operators.assign', $eventA), [
                'user_id' => $operator->id,
            ])->assertRedirect();

        // Sekarang operator bisa akses roster & scan
        $this->actingAsTenant($operator, $tenantA)
            ->getJson(route('app.events.checkin.roster', $eventA))
            ->assertOk();

        $this->actingAsTenant($operator, $tenantA)
            ->postJson(route('app.events.checkin.scan', $eventA), [
                'event_session_id' => $sessionA->id,
                'method' => 'qr',
                'qr_payload' => app(GuestQrService::class)->makePayload($guestA),
                'client_uuid' => Str::uuid()->toString(),
            ])->assertOk();

        // Isolasi tenant: Tenant B tidak bisa mengakses check-in Tenant A
        ['user' => $ownerB, 'tenant' => $tenantB] = $this->createTenantWithUser();
        $this->enablePersonalPlan($tenantB->id);

        $this->actingAsTenant($ownerB, $tenantB)
            ->getJson(route('app.events.checkin.roster', $eventA))
            ->assertNotFound();
    }
}

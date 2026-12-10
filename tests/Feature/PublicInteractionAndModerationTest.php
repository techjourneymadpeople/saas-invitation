<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\GiftAccountType;
use App\Enums\RsvpStatus;
use App\Enums\WishStatus;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\GiftAccount;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\Template;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wish;
use App\Notifications\NewRsvpNotification;
use Database\Seeders\TemplateSampleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class PublicInteractionAndModerationTest extends TestCase
{
    use CreatesTenantUsers;

    /**
     * @return array{owner: User, tenant: Tenant, event: Event, session: EventSession, invitation: Invitation}
     */
    private function createPublishedInvitation(string $slug = 'rina-budi-rsvp'): array
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);

        $event = Event::create([
            'name' => 'Pernikahan Rina & Budi',
            'type' => EventType::Wedding,
            'slug' => 'event-'.$slug,
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(15),
            'status' => EventStatus::Published,
        ]);

        $session = $event->sessions()->create([
            'title' => 'Akad Nikah',
            'starts_at' => now()->addDays(15),
            'venue_name' => 'Masjid Agung',
            'sort' => 1,
        ]);

        $invitation = $event->invitations()->create([
            'title' => 'The Wedding of Rina & Budi',
            'slug' => $slug,
            'template_version_id' => $template->current_version_id,
            'content' => [
                'couple' => [
                    'names' => 'Rina & Budi',
                ],
                'event' => [
                    'title' => 'Walimatul Ursy',
                    'starts_at' => now()->addDays(15)->toIso8601String(),
                    'location' => 'Masjid Agung',
                ],
                'invitation' => [
                    'greeting' => 'Mohon doa restu.',
                ],
            ],
            'is_published' => true,
        ]);

        return compact('owner', 'tenant', 'event', 'session', 'invitation');
    }

    public function test_public_rsvp_creates_record_validates_sessions_sends_notification_and_blocks_honeypot(): void
    {
        Notification::fake();

        ['owner' => $owner, 'event' => $event, 'session' => $session, 'invitation' => $invitation] = $this->createPublishedInvitation('rsvp-test-1');

        $guest = $event->guests()->create([
            'name' => 'Siti Aminah',
            'phone' => '08123456789',
            'email' => 'siti@example.com',
            'pax' => 2,
        ]);

        // Honeypot filled => rejected
        $this->postJson("/api/public/invitations/{$invitation->slug}/rsvp", [
            'guest_name' => 'Bot Spam',
            'status' => 'attending',
            'pax' => 1,
            'website' => 'https://spam.example.com',
        ])->assertStatus(422);

        // Foreign session_id => rejected
        $this->postJson("/api/public/invitations/{$invitation->slug}/rsvp", [
            'guest_name' => 'Siti Aminah',
            'status' => 'attending',
            'pax' => 2,
            'session_ids' => [999999],
        ])->assertStatus(422);

        // Valid RSVP
        $response = $this->postJson("/api/public/invitations/{$invitation->slug}/rsvp", [
            'guest_code' => $guest->code,
            'guest_name' => 'Siti Aminah',
            'status' => 'attending',
            'pax' => 2,
            'session_ids' => [$session->id],
            'note' => 'InsyaAllah hadir tepat waktu.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('rsvp.status', 'attending')
            ->assertJsonPath('rsvp.pax', 2);

        $this->assertDatabaseHas('rsvps', [
            'event_id' => $event->id,
            'invitation_id' => $invitation->id,
            'guest_id' => $guest->id,
            'guest_name' => 'Siti Aminah',
            'status' => RsvpStatus::Attending->value,
            'pax' => 2,
        ]);

        Notification::assertSentTo($owner, NewRsvpNotification::class);
    }

    public function test_public_wishes_enter_pending_block_spam_and_only_approved_are_returned(): void
    {
        ['event' => $event, 'invitation' => $invitation] = $this->createPublishedInvitation('wish-test-1');

        // URL spam blocked
        $this->postJson("/api/public/invitations/{$invitation->slug}/wishes", [
            'author_name' => 'Spammer',
            'message' => 'Kunjungi https://promo-judi.example.com sekarang!',
        ])->assertStatus(422);

        // Valid wish enters pending
        $this->postJson("/api/public/invitations/{$invitation->slug}/wishes", [
            'author_name' => 'Dewi Lestari',
            'message' => 'Selamat menempuh hidup baru, semoga sakinah mawaddah warahmah.',
        ])->assertCreated()
            ->assertJsonPath('status', 'ok');

        $wish = Wish::withoutGlobalScopes()->where('event_id', $event->id)->firstOrFail();
        $this->assertSame(WishStatus::Pending, $wish->status);

        // 5-min duplicate from same IP blocked
        $this->postJson("/api/public/invitations/{$invitation->slug}/wishes", [
            'author_name' => 'Dewi Lestari',
            'message' => 'Selamat menempuh hidup baru, semoga sakinah mawaddah warahmah.',
        ])->assertStatus(422);

        // Pending wish NOT returned in public GET
        $this->getJson("/api/public/invitations/{$invitation->slug}/wishes")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Approve wish
        $wish->update(['status' => WishStatus::Approved, 'moderated_at' => now()]);

        $getResponse = $this->getJson("/api/public/invitations/{$invitation->slug}/wishes")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author_name', 'Dewi Lestari');

        $this->assertArrayNotHasKey('ip_hash', $getResponse->json('data.0'));
        $this->assertArrayNotHasKey('phone', $getResponse->json('data.0'));
        $this->assertArrayNotHasKey('email', $getResponse->json('data.0'));
    }

    public function test_public_rsvp_and_wish_endpoints_enforce_rate_limiting(): void
    {
        ['invitation' => $invitation] = $this->createPublishedInvitation('ratelimit-test-1');

        RateLimiter::clear('public-rsvp');

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson("/api/public/invitations/{$invitation->slug}/rsvp", [
                'guest_name' => "Tamu {$i}",
                'status' => 'maybe',
                'pax' => 1,
            ])->assertCreated();
        }

        $this->postJson("/api/public/invitations/{$invitation->slug}/rsvp", [
            'guest_name' => 'Tamu 11',
            'status' => 'maybe',
            'pax' => 1,
        ])->assertStatus(429);
    }

    public function test_tenant_can_moderate_wishes_manage_gift_accounts_and_public_page_renders_them(): void
    {
        ['owner' => $owner, 'tenant' => $tenant, 'event' => $event, 'invitation' => $invitation] = $this->createPublishedInvitation('moderation-test-1');

        $wish = Wish::create([
            'event_id' => $event->id,
            'invitation_id' => $invitation->id,
            'author_name' => 'Hendra Wijaya',
            'message' => 'Semoga langgeng selamanya.',
            'status' => WishStatus::Pending,
        ]);

        // View interactions page
        $this->actingAsTenant($owner, $tenant)
            ->get(route('app.events.interactions.index', $event))
            ->assertOk()
            ->assertSee('Hendra Wijaya');

        // Approve wish
        $this->actingAsTenant($owner, $tenant)
            ->post(route('app.events.wishes.approve', [$event, $wish]))
            ->assertRedirect();

        $this->assertSame(WishStatus::Approved, $wish->fresh()->status);

        // Reject wish
        $this->actingAsTenant($owner, $tenant)
            ->post(route('app.events.wishes.reject', [$event, $wish]))
            ->assertRedirect();

        $this->assertSame(WishStatus::Rejected, $wish->fresh()->status);

        // Re-approve for public render check
        $this->actingAsTenant($owner, $tenant)
            ->post(route('app.events.wishes.approve', [$event, $wish]))
            ->assertRedirect();

        // Store gift accounts (bank + qris)
        $this->actingAsTenant($owner, $tenant)
            ->post(route('app.events.gift-accounts.store', $event), [
                'type' => GiftAccountType::Bank->value,
                'provider' => 'Bank Mandiri',
                'account_number' => '137000999888',
                'account_name' => 'Rina & Budi',
            ])->assertRedirect();

        $this->actingAsTenant($owner, $tenant)
            ->post(route('app.events.gift-accounts.store', $event), [
                'type' => GiftAccountType::Qris->value,
                'provider' => 'QRIS Acara',
                'account_name' => 'Rina & Budi',
                'qris_image_url' => '/storage/qris-test.webp',
            ])->assertRedirect();

        $this->assertDatabaseCount('gift_accounts', 2);

        // Public page renders approved wish and gift accounts
        $this->get("/{$invitation->slug}")
            ->assertOk()
            ->assertSee('Hendra Wijaya')
            ->assertSee('Bank Mandiri')
            ->assertSee('137000999888');

        // Delete gift account and wish
        $giftAccount = GiftAccount::where('event_id', $event->id)->firstOrFail();

        $this->actingAsTenant($owner, $tenant)
            ->delete(route('app.events.gift-accounts.destroy', [$event, $giftAccount]))
            ->assertRedirect();

        $this->actingAsTenant($owner, $tenant)
            ->delete(route('app.events.wishes.destroy', [$event, $wish]))
            ->assertRedirect();

        $this->assertDatabaseMissing('gift_accounts', ['id' => $giftAccount->id]);
        $this->assertDatabaseMissing('wishes', ['id' => $wish->id]);
    }

    public function test_tenant_isolation_prevents_idor_on_interactions_wishes_and_gift_accounts(): void
    {
        ['event' => $eventA, 'invitation' => $invitationA] = $this->createPublishedInvitation('idor-a-1');

        $wishA = Wish::create([
            'event_id' => $eventA->id,
            'invitation_id' => $invitationA->id,
            'author_name' => 'Tamu A',
            'message' => 'Selamat ya!',
            'status' => WishStatus::Pending,
        ]);

        $giftA = GiftAccount::create([
            'event_id' => $eventA->id,
            'type' => GiftAccountType::Bank,
            'provider' => 'BCA',
            'account_number' => '99887766',
            'account_name' => 'Pemilik A',
            'is_active' => true,
        ]);

        // Switch to Tenant B
        ['user' => $ownerB, 'tenant' => $tenantB] = $this->createTenantWithUser();
        $this->actingAsTenant($ownerB, $tenantB);

        $this->get(route('app.events.interactions.index', $eventA))->assertNotFound();
        $this->post(route('app.events.wishes.approve', [$eventA, $wishA]))->assertNotFound();
        $this->post(route('app.events.wishes.reject', [$eventA, $wishA]))->assertNotFound();
        $this->delete(route('app.events.wishes.destroy', [$eventA, $wishA]))->assertNotFound();
        $this->post(route('app.events.gift-accounts.store', $eventA), [
            'type' => 'bank',
            'provider' => 'BRI',
            'account_number' => '11223344',
            'account_name' => 'Attacker',
        ])->assertNotFound();
        $this->delete(route('app.events.gift-accounts.destroy', [$eventA, $giftA]))->assertNotFound();
    }
}

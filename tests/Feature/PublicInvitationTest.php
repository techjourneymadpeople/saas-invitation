<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\InviteStatus;
use App\Models\Event;
use App\Models\Template;
use App\Services\InvitationRenderer;
use Database\Seeders\TemplateSampleSeeder;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class PublicInvitationTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_public_invitation_renders_personal_guest_marks_opened_and_sets_og_and_csp_headers(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Pernikahan Rina & Budi',
            'type' => EventType::Wedding,
            'slug' => 'event-rina-budi',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(15),
            'status' => EventStatus::Published,
        ]);
        $event->sessions()->create([
            'title' => 'Akad Nikah',
            'starts_at' => now()->addDays(15),
            'venue_name' => 'Masjid Agung',
            'sort' => 1,
        ]);

        $invitation = $event->invitations()->create([
            'title' => 'The Wedding of Rina & Budi',
            'slug' => 'rina-budi-forever',
            'template_version_id' => $template->current_version_id,
            'content' => [
                'couple' => [
                    'names' => 'Rina & Budi',
                    'photo' => '/images/rina-budi.webp',
                ],
                'event' => [
                    'title' => 'Walimatul Ursy',
                    'starts_at' => now()->addDays(15)->toIso8601String(),
                    'location' => 'Masjid Agung',
                ],
                'invitation' => [
                    'greeting' => 'Mohon doa restu Bapak/Ibu.',
                ],
                'music' => [
                    'title' => 'Akustik',
                    'url' => '/audio/akustik.mp3',
                    'autoplay' => true,
                    'loop' => true,
                ],
            ],
            'is_published' => true,
        ]);

        $guest = $event->guests()->create([
            'name' => 'Bapak Hendra',
            'pax' => 2,
            'invite_status' => InviteStatus::Sent,
        ]);

        $response = $this->get('/rina-budi-forever?to='.$guest->code);

        $response->assertStatus(200);
        $response->assertSee('Rina &amp; Budi', false);
        $response->assertSee('Bapak Hendra');
        $response->assertSee('Akad Nikah');
        $response->assertSee('data-block="rsvp"', false);
        $response->assertSee('data-block="wishes"', false);
        $response->assertSee('data-block="gift"', false);
        $response->assertSee('data-block="music"', false);

        // Meta OG untuk WhatsApp
        $response->assertSee('<meta property="og:title" content="The Wedding of Rina &amp; Budi">', false);
        $response->assertSee('<meta property="og:description" content="Mohon doa restu Bapak/Ibu.">', false);
        $response->assertSee('og:image', false);

        // Header keamanan & CSP
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));

        // Status tamu ditandai menjadi dibuka
        $this->assertSame(InviteStatus::Opened, $guest->fresh()->invite_status);
    }

    public function test_public_invitation_caches_html_and_invalidates_on_data_or_template_change(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Cache',
            'type' => EventType::Wedding,
            'slug' => 'acara-cache',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $invitation = $event->invitations()->create([
            'title' => 'Undangan Cache',
            'slug' => 'undangan-cache',
            'template_version_id' => $template->current_version_id,
            'content' => ['couple' => ['names' => 'Nama Awal']],
            'is_published' => true,
        ]);

        $cacheKey = app(InvitationRenderer::class)->cacheKey($invitation->id);
        $this->assertFalse(Cache::has($cacheKey));

        // Request pertama mengisi cache
        $this->get('/undangan-cache')->assertStatus(200)->assertSee('Nama Awal');
        $this->assertTrue(Cache::has($cacheKey));

        // Perubahan data undangan meng-invalidate cache
        $invitation->update(['content' => ['couple' => ['names' => 'Nama Diperbarui']]]);
        $this->assertFalse(Cache::has($cacheKey));

        $this->get('/undangan-cache')->assertStatus(200)->assertSee('Nama Diperbarui');
        $this->assertTrue(Cache::has($cacheKey));

        // Perubahan template version meng-invalidate cache dan sanitasi ulang saat render
        $version = $invitation->templateVersion;
        $version->update(['html' => '<section><h1>{{couple.names}}</h1><script>alert("xss")</script></section>']);
        $this->assertFalse(Cache::has($cacheKey));

        $rendered = $this->get('/undangan-cache');
        $rendered->assertStatus(200);
        $rendered->assertSee('Nama Diperbarui');
        $rendered->assertDontSee('alert("xss")', false);
    }

    public function test_unpublished_expired_invitations_return_404_and_foreign_guest_code_does_not_leak(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara B',
            'type' => EventType::Wedding,
            'slug' => 'acara-pub-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $guestB = $eventB->guests()->create([
            'name' => 'Tamu Rahasia B',
            'pax' => 1,
            'invite_status' => InviteStatus::Pending,
        ]);

        $this->actingAsTenant($userA, $tenantA);
        $eventA = Event::create([
            'name' => 'Acara A',
            'type' => EventType::Wedding,
            'slug' => 'acara-pub-a',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $invitationA = $eventA->invitations()->create([
            'title' => 'Undangan A',
            'slug' => 'undangan-pub-a',
            'content' => ['couple' => ['names' => 'Pasangan A']],
            'is_published' => false,
        ]);

        // Belum terbit -> 404
        $this->get('/undangan-pub-a')->assertStatus(404);

        // Terbitkan, lalu uji kode tamu milik Tenant B tidak bocor di undangan A
        $invitationA->update(['is_published' => true]);
        $res = $this->get('/undangan-pub-a?to='.$guestB->code);
        $res->assertStatus(200);
        $res->assertDontSee('Tamu Rahasia B');
        $res->assertSee('Tamu Undangan');
        $this->assertSame(InviteStatus::Pending, $guestB->fresh()->invite_status);

        // Acara kedaluwarsa -> 404
        $eventA->update(['status' => EventStatus::Expired]);
        $this->get('/undangan-pub-a')->assertStatus(404);
    }
}

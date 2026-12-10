<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Template;
use Database\Seeders\TemplateSampleSeeder;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class InvitationPublishAndUnavailableTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_completeness_validation_blocks_incomplete_publish_and_allows_complete_publish_and_unpublish(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Pernikahan Tari & Dimas',
            'type' => EventType::Wedding,
            'slug' => 'tari-dimas-event',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(20),
            'status' => EventStatus::Draft,
        ]);

        $invitation = $event->invitations()->create([
            'title' => 'Undangan Tari & Dimas',
            'slug' => 'tari-dimas-2026',
            'template_version_id' => $template->current_version_id,
            'content' => [],
            'is_published' => false,
        ]);

        // Gagal terbit karena belum ada sesi dan field wajib template belum diisi
        $this->post(route('app.events.invitation.publish', $event))
            ->assertSessionHasErrors(['publish']);

        $this->assertFalse($invitation->fresh()->is_published);

        // Tambahkan sesi dan isi field wajib dari template
        $event->sessions()->create([
            'title' => 'Akad Nikah',
            'starts_at' => now()->addDays(20),
            'venue_name' => 'Masjid Agung',
            'sort' => 1,
        ]);

        $requiredContent = [];
        foreach ($template->currentVersion->fields ?? [] as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '' || str_starts_with($key, 'guest.')) {
                continue;
            }
            data_set($requiredContent, $key, 'Nilai Wajib Terisi');
        }
        $invitation->update(['content' => $requiredContent]);

        // Sekarang berhasil terbit & event status otomatis menjadi published
        $this->post(route('app.events.invitation.publish', $event))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->fresh()->is_published);
        $this->assertSame(EventStatus::Published, $event->fresh()->status);

        $this->get('/tari-dimas-2026')->assertOk();

        // Unpublish / tarik undangan
        $this->post(route('app.events.invitation.unpublish', $event))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($invitation->fresh()->is_published);
    }

    public function test_public_unavailable_page_renders_for_unpublished_expired_and_missing_invitations(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Uji Tidak Tersedia',
            'type' => EventType::Wedding,
            'slug' => 'event-unavailable-test',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(10),
            'status' => EventStatus::Published,
        ]);

        $invitation = $event->invitations()->create([
            'title' => 'Undangan Uji',
            'slug' => 'undangan-uji-tersedia',
            'content' => ['theme' => 'classic-gold', 'host_names' => 'A & B'],
            'is_published' => false,
        ]);

        // Ditarik / belum terbit -> halaman Undangan Tidak Tersedia (404)
        $this->get('/undangan-uji-tersedia')
            ->assertStatus(404)
            ->assertSee('Undangan Tidak Tersedia')
            ->assertSee('sedang ditarik atau belum diterbitkan');

        // Terbit lalu kedaluwarsa -> halaman Undangan Kedaluwarsa (404)
        $invitation->update(['is_published' => true]);
        $event->update(['status' => EventStatus::Expired]);

        $this->get('/undangan-uji-tersedia')
            ->assertStatus(404)
            ->assertSee('Undangan Kedaluwarsa')
            ->assertSee('Masa aktif undangan ini telah berakhir');

        // Slug tidak ada -> halaman Undangan Tidak Ditemukan (404)
        $this->get('/slug-yang-tidak-pernah-ada-999')
            ->assertStatus(404)
            ->assertSee('Undangan Tidak Ditemukan');
    }

    public function test_slug_conflict_and_reserved_slug_provide_suggestions_and_check_endpoint_works(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        $this->actingAsTenant($userA, $tenantA);

        $eventA = Event::create([
            'name' => 'Acara A',
            'type' => EventType::Wedding,
            'slug' => 'acara-a-unik',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(10),
            'status' => EventStatus::Published,
        ]);
        $eventA->invitations()->create([
            'title' => 'Undangan A',
            'slug' => 'pasangan-populer',
            'content' => ['theme' => 'classic-gold', 'host_names' => 'A & B'],
            'is_published' => true,
        ]);

        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();
        $this->actingAsTenant($userB, $tenantB);

        $eventB = Event::create([
            'name' => 'Acara B',
            'type' => EventType::Wedding,
            'slug' => 'acara-b-unik',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(10),
            'status' => EventStatus::Published,
        ]);
        $eventB->sessions()->create([
            'title' => 'Resepsi',
            'starts_at' => now()->addDays(10),
            'venue_name' => 'Gedung B',
            'sort' => 1,
        ]);
        $eventB->invitations()->create([
            'title' => 'Undangan B',
            'slug' => 'undangan-b-unik',
            'content' => ['theme' => 'classic-gold', 'host_names' => 'C & D'],
            'is_published' => false,
        ]);

        // Bentrok dengan slug milik Tenant A -> gagal dengan saran slug
        $this->put(route('app.events.invitation.update', $eventB), [
            'title' => 'Undangan B',
            'slug' => 'pasangan-populer',
            'theme' => 'classic-gold',
            'host_names' => 'C & D',
        ])->assertSessionHasErrors(['slug']);

        // Slug sistem yang dicadangkan ('admin') -> ditolak
        $this->post(route('app.events.invitation.publish', $eventB), [
            'slug' => 'admin',
        ])->assertSessionHasErrors(['slug']);

        // Endpoint check-slug mengembalikan saran saat bentrok dan available=true saat kosong
        $this->getJson(route('app.events.invitation.check-slug', ['event' => $eventB, 'slug' => 'pasangan-populer']))
            ->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonPath('suggestion', 'pasangan-populer-2');

        $this->getJson(route('app.events.invitation.check-slug', ['event' => $eventB, 'slug' => 'pasangan-populer-2']))
            ->assertOk()
            ->assertJsonPath('available', true);
    }

    public function test_tenant_isolation_prevents_idor_on_publish_unpublish_and_check_slug(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        $this->actingAsTenant($userA, $tenantA);

        $eventA = Event::create([
            'name' => 'Acara Rahasia A',
            'type' => EventType::Wedding,
            'slug' => 'rahasia-a-publish',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->addDays(10),
            'status' => EventStatus::Published,
        ]);
        $eventA->invitations()->create([
            'title' => 'Undangan A',
            'slug' => 'rahasia-a-undangan',
            'content' => ['theme' => 'classic-gold', 'host_names' => 'A & B'],
            'is_published' => false,
        ]);

        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();
        $this->actingAsTenant($userB, $tenantB);

        $this->post(route('app.events.invitation.publish', $eventA))->assertNotFound();
        $this->post(route('app.events.invitation.unpublish', $eventA))->assertNotFound();
        $this->getJson(route('app.events.invitation.check-slug', ['event' => $eventA, 'slug' => 'tes']))->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\TemplateStatus;
use App\Models\Event;
use App\Models\MusicTrack;
use App\Models\Template;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class InvitationCustomizationTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_tenant_can_select_template_fill_auto_form_choose_or_upload_music_and_preview_real_data(): void
    {
        Storage::fake('public');
        $this->seed(PlanSeeder::class);
        $this->createPublishedTemplate(['slug' => 'klasik-emas']);

        $platformTrack = MusicTrack::create([
            'tenant_id' => null,
            'title' => 'Lagu Romantis Platform',
            'artist' => 'Orkestra',
            'url' => '/audio/platform-romantis.mp3',
            'is_active' => true,
        ]);

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Pernikahan Rina & Budi',
            'type' => EventType::Wedding,
            'slug' => 'pernikahan-rina-budi',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $invitation = $event->invitations()->create([
            'title' => 'Undangan Rina & Budi',
            'slug' => 'undangan-rina-budi',
            'content' => [],
            'is_published' => false,
        ]);
        $event->sessions()->create([
            'title' => 'Akad Nikah',
            'starts_at' => '2027-01-10 08:00:00',
            'venue_name' => 'Masjid Istiqlal',
            'sort' => 1,
        ]);

        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        // 1. Pilih template
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.invitation.template', $event), [
                'template_id' => $template->id,
            ])
            ->assertRedirect(route('app.events.invitation.customize', $event));

        $this->assertSame($template->current_version_id, $invitation->fresh()->template_version_id);

        // 2. Halaman customize merender form otomatis dari fields
        $editPage = $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.invitation.customize', $event));
        $editPage->assertStatus(200);
        $editPage->assertSee('fields[couple][names]', false);
        $editPage->assertSee('Lagu Romantis Platform');

        // 3. Simpan content sesuai tipe field + pilih musik pustaka platform
        $this->actingAsTenant($user, $tenant)
            ->put(route('app.events.invitation.content', $event), [
                'fields' => [
                    'couple' => [
                        'names' => 'Rina & Budi',
                        'photo' => '/images/couple.webp',
                        'bride' => 'Rina Wijaya',
                        'groom' => 'Budi Santoso',
                    ],
                    'event' => [
                        'title' => 'Walimatul Ursy',
                        'starts_at' => '2027-01-10T08:00',
                        'location' => 'Masjid Istiqlal Jakarta',
                        'map_url' => 'https://maps.google.com/?q=-6.1702,106.8314',
                    ],
                    'invitation' => [
                        'greeting' => 'Assalamualaikum Warahmatullahi Wabarakatuh.',
                        'story' => 'Kisah perjalanan kami.',
                    ],
                ],
                'gallery_layout' => 'carousel',
                'gallery_images' => [
                    ['url' => 'https://images.unsplash.com/photo-1519741497674-611481863552', 'caption' => 'Prewed 1'],
                    ['url' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc', 'caption' => 'Prewed 2'],
                ],
                'music_track_id' => $platformTrack->id,
                'music_autoplay' => '1',
                'music_loop' => '1',
            ])
            ->assertRedirect(route('app.events.invitation.customize', $event));

        $invitation->refresh();
        $this->assertSame('Rina & Budi', data_get($invitation->content, 'couple.names'));
        $this->assertSame('carousel', data_get($invitation->content, 'gallery_layout'));
        $this->assertCount(2, data_get($invitation->content, 'gallery', []));
        $this->assertSame($platformTrack->id, data_get($invitation->content, 'music.track_id'));
        $this->assertSame('/audio/platform-romantis.mp3', data_get($invitation->content, 'music.url'));

        // 4. Unggah musik sendiri milik tenant
        $audioFile = UploadedFile::fake()->create('lagu-saya.mp3', 512, 'audio/mpeg');
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.invitation.music', $event), [
                'title' => 'Lagu Kustom Kami',
                'artist' => 'Akustik',
                'audio_file' => $audioFile,
            ])
            ->assertRedirect(route('app.events.invitation.customize', $event));

        $uploadedTrack = MusicTrack::where('tenant_id', $tenant->id)->where('title', 'Lagu Kustom Kami')->first();
        $this->assertNotNull($uploadedTrack);
        $this->assertSame($uploadedTrack->id, data_get($invitation->fresh()->content, 'music.track_id'));

        // 5. Pratinjau dengan data asli
        $preview = $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.invitation.preview', [$event, 'width' => 360]));
        $preview->assertStatus(200);
        $preview->assertSee('Rina &amp; Budi', false);
        $preview->assertSee('Akad Nikah');
        $preview->assertSee('Lagu Kustom Kami');
    }

    public function test_content_validation_enforces_field_types_and_rejects_draft_templates(): void
    {
        $this->createPublishedTemplate(['slug' => 'klasik-emas']);

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Uji Validasi',
            'type' => EventType::Wedding,
            'slug' => 'acara-uji-validasi-content',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $template = Template::where('slug', 'klasik-emas')->firstOrFail();
        $event->invitations()->create([
            'title' => 'Undangan Validasi',
            'slug' => 'undangan-uji-validasi-content',
            'template_version_id' => $template->current_version_id,
            'content' => [],
        ]);

        // Template draft tidak dapat dipilih
        $draftTemplate = Template::create([
            'name' => 'Template Draft',
            'slug' => 'template-draft-saja',
            'status' => TemplateStatus::Draft,
        ]);
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.invitation.template', $event), ['template_id' => $draftTemplate->id])
            ->assertSessionHasErrors(['template_id']);

        // Validasi tipe field (url tidak valid, datetime tidak valid, required kosong)
        $this->actingAsTenant($user, $tenant)
            ->put(route('app.events.invitation.content', $event), [
                'fields' => [
                    'couple' => ['names' => ''],
                    'event' => [
                        'starts_at' => 'bukan-tanggal',
                        'map_url' => 'bukan-url',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'fields.couple.names',
                'fields.event.starts_at',
                'fields.event.map_url',
            ]);
    }

    public function test_tenant_a_cannot_customize_preview_or_use_music_from_tenant_b(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara B',
            'type' => EventType::Wedding,
            'slug' => 'acara-kustom-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $eventB->invitations()->create([
            'title' => 'Undangan B',
            'slug' => 'undangan-kustom-b',
        ]);
        $trackB = MusicTrack::create([
            'tenant_id' => $tenantB->id,
            'title' => 'Musik Privat B',
            'url' => '/audio/b.mp3',
            'is_active' => true,
        ]);

        $this->actingAsTenant($userA, $tenantA);
        $eventA = Event::create([
            'name' => 'Acara A',
            'type' => EventType::Wedding,
            'slug' => 'acara-kustom-a',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $eventA->invitations()->create([
            'title' => 'Undangan A',
            'slug' => 'undangan-kustom-a',
        ]);

        // Tenant A tidak dapat mengakses kustomisasi / pratinjau milik Tenant B (404)
        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.invitation.customize', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.invitation.preview', $eventB))
            ->assertStatus(404);

        // Tenant A tidak dapat memilih music_track_id unggahan milik Tenant B
        $this->actingAsTenant($userA, $tenantA)
            ->put(route('app.events.invitation.content', $eventA), [
                'music_track_id' => $trackB->id,
            ])
            ->assertSessionHasErrors(['music_track_id']);
    }
}

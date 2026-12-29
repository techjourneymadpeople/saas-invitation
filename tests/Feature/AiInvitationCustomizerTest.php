<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\InviteStatus;
use App\Enums\TemplateStatus;
use App\Models\AiProvider;
use App\Models\Event;
use App\Models\Template;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class AiInvitationCustomizerTest extends TestCase
{
    use CreatesTenantUsers;

    protected function createPublishedMasterTemplate(string $slug = 'sage-elegan', bool $isPremium = false): Template
    {
        $template = Template::create([
            'name' => 'Sage Elegan',
            'slug' => $slug,
            'category' => 'wedding',
            'design_style' => 'minimalist',
            'is_premium' => $isPremium,
            'status' => TemplateStatus::Published,
        ]);

        $version = $template->versions()->create([
            'version' => 1,
            'project_data' => [
                'blueprint' => ['palette' => 'Sage & Cream', 'prompt' => 'Minimalis hangat'],
                'supports' => ['rsvp'],
                'sample' => ['couple' => ['names' => 'Rina & Budi']],
            ],
            'html' => '<div class="tpl-wrapper"><h1>{{couple.names}}</h1><p>{{guest.name}}</p><div data-block="rsvp"></div></div>',
            'css' => '.tpl-wrapper { color: #333; }',
            'fields' => [
                ['key' => 'couple.names', 'label' => 'Nama Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
            ],
            'published_at' => now(),
        ]);

        $template->forceFill(['current_version_id' => $version->id])->save();

        return $template->fresh('currentVersion');
    }

    public function test_gallery_use_template_to_generate_ai_and_chat_revision_flow(): void
    {
        AiProvider::create([
            'name' => 'Gemini Default',
            'driver' => AiProvider::DRIVER_GEMINI,
            'model' => 'gemini-2.5-flash',
            'api_key' => 'secret-key',
            'is_default' => true,
            'is_active' => true,
        ]);

        $template = $this->createPublishedMasterTemplate('sage-elegan');

        // 1. Klik Pakai Template Ini -> Register -> Buat Acara
        $this->post(route('marketing.templates.use', $template->slug))
            ->assertRedirect(route('register'))
            ->assertSessionHas('selected_template_id', $template->id);

        $settings = app(SystemSettings::class);
        $settings->allow_registration = true;
        $settings->save();

        $this->post('/register', [
            'name' => 'Sari',
            'email' => 'sari-ai@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertRedirect(route('app.events.create'));

        $this->post(route('app.events.store'), [
            'name' => 'Pernikahan Sari & Andi',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published->value,
        ])->assertRedirect();

        $event = Event::where('name', 'Pernikahan Sari & Andi')->firstOrFail();
        $invitation = $event->primaryInvitation;
        $this->assertSame($template->current_version_id, $invitation->template_version_id);

        $event->sessions()->create([
            'title' => 'Akad Nikah',
            'starts_at' => now()->addDays(10),
            'venue_name' => 'Masjid Agung',
            'sort' => 1,
        ]);

        $guest = $event->guests()->create([
            'name' => 'Pak Joko',
            'pax' => 2,
            'invite_status' => InviteStatus::Pending,
        ]);

        // 2. Generate & Chat Revisi AI (dengan payload XSS diuji tersanitasi & blok rsvp tetap utuh)
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'html' => '<div class="tpl-wrapper"><h1>Sari &amp; Andi</h1><p>Kepada: {{guest.name}}</p><div data-block="rsvp"></div></div>',
                                    'css' => '.tpl-wrapper { font-family: "Playfair Display", serif; color: #2f4f4f; }',
                                    'assistant_message' => 'Undangan Anda sudah disesuaikan dengan font Playfair Display dan nuansa hijau sage.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'html' => '<div class="tpl-wrapper"><h1 class="gold">Sari &amp; Andi Selamanya</h1><p>Kepada: {{guest.name}}</p><script>alert("xss")</script><div data-block="rsvp"></div></div>',
                                    'css' => '.tpl-wrapper .gold { color: #d4af37; }',
                                    'assistant_message' => 'Judul diubah menjadi emas.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $this->post(route('app.events.invitation.generate-ai', $event), [
            'font' => 'Playfair Display',
            'color_palette' => 'Hijau sage & cream',
        ])->assertRedirect(route('app.events.invitation.customize', $event));

        $invitation->refresh();
        $this->assertSame(1, $invitation->ai_generations_used);
        $this->assertStringContainsString('Sari &amp; Andi', (string) $invitation->custom_html);
        // Master Template tidak berubah
        $this->assertStringContainsString('{{couple.names}}', (string) $template->currentVersion->fresh()->html);

        $this->post(route('app.events.invitation.revise-ai', $event), [
            'instruction' => 'Ubah warna judul jadi emas dan tambah kata Selamanya',
        ])->assertRedirect(route('app.events.invitation.customize', $event));

        $invitation->refresh();
        $this->assertSame(2, $invitation->ai_generations_used);
        $this->assertStringNotContainsString('<script', strtolower((string) $invitation->custom_html));
        $this->assertStringContainsString('data-block="rsvp"', (string) $invitation->custom_html);

        // 3. Publish & Render publik personal
        $this->post(route('app.events.invitation.publish', $event))->assertRedirect();

        $this->get("/{$invitation->slug}?to={$guest->code}")
            ->assertOk()
            ->assertSee('Sari &amp; Andi Selamanya', false)
            ->assertSee('Pak Joko');
    }

    public function test_tenant_cannot_generate_or_revise_other_tenants_invitation(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara B',
            'type' => EventType::Wedding,
            'slug' => 'acara-ai-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $eventB->invitations()->create(['title' => 'Undangan B', 'slug' => 'undangan-ai-b']);

        $this->actingAsTenant($userA, $tenantA);
        $this->post(route('app.events.invitation.generate-ai', $eventB), ['font' => 'Serif'])->assertForbidden();
        $this->post(route('app.events.invitation.revise-ai', $eventB), ['instruction' => 'Ubah warna'])->assertForbidden();
    }

    public function test_ai_generation_quota_is_enforced_per_plan(): void
    {
        $this->seed(\Database\Seeders\PlanSeeder::class);

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $template = $this->createPublishedMasterTemplate('starter-tpl', false);
        $premiumTemplate = $this->createPublishedMasterTemplate('premium-tpl', true);

        $event = Event::create([
            'name' => 'Acara Kuota AI',
            'type' => EventType::Wedding,
            'slug' => 'acara-kuota-ai',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Starter-free ditolak memilih template premium
        $this->post(route('app.events.invitation.template', $event), [
            'template_id' => $premiumTemplate->id,
        ])->assertSessionHasErrors(['template_id', 'quota']);

        $invitation = $event->invitations()->create([
            'title' => 'Undangan Kuota AI',
            'slug' => 'undangan-kuota-ai',
            'template_version_id' => $template->current_version_id,
            'ai_generations_used' => 3, // starter-free limit = 3
        ]);

        $this->post(route('app.events.invitation.generate-ai', $event), ['font' => 'Serif'])
            ->assertSessionHasErrors(['quota']);

        $this->post(route('app.events.invitation.revise-ai', $event), ['instruction' => 'Ubah warna'])
            ->assertSessionHasErrors(['quota']);
    }
}

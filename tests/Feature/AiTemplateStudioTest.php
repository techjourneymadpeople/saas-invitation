<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\AiProvider;
use App\Models\Template;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AiTemplateStudioTest extends TestCase
{
    public function test_admin_can_generate_master_template_with_ai_revise_via_chat_and_publish(): void
    {
        $editor = User::where('email', 'editor@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        AiProvider::create([
            'name' => 'Gemini Studio',
            'driver' => AiProvider::DRIVER_GEMINI,
            'model' => 'gemini-2.5-flash',
            'api_key' => 'test-key',
            'is_default' => true,
            'is_active' => true,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'html' => '<div class="tpl-wrapper"><h1>{{couple.names}}</h1><p>Yth. {{guest.name}}</p><script>alert("xss")</script><div data-block="rsvp"></div></div>',
                                    'css' => '.tpl-wrapper { color: #2c2115; behavior: url(evil.htc); }',
                                    'fields' => [
                                        ['key' => 'couple.names', 'label' => 'Nama Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
                                    ],
                                    'sample' => ['couple' => ['names' => 'Rina & Budi']],
                                    'assistant_message' => 'Desain awal berhasil dibuat.',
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
                                    'html' => '<div class="tpl-wrapper"><h1 class="gold">{{couple.names}}</h1><p>{{invitation.greeting}}</p><p>Yth. {{guest.name}}</p><div data-block="rsvp"></div></div>',
                                    'css' => '.tpl-wrapper { color: #c59d5f; }',
                                    'fields' => [
                                        ['key' => 'couple.names', 'label' => 'Nama Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
                                    ],
                                    'sample' => ['couple' => ['names' => 'Rina & Budi']],
                                    'assistant_message' => 'Warna diubah menjadi emas dan salam pembuka ditambahkan.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        // 1. Generate Master Template dengan AI
        $response = $this->actingAs($editor)->post(route('admin.templates.store'), [
            'name' => 'Sage Gold AI',
            'category' => 'wedding',
            'design_style' => 'luxury',
            'generate_with_ai' => '1',
            'palette' => 'Sage & Emas',
            'prompt' => 'Buat desain elegan',
            'supports' => ['rsvp'],
        ]);

        $template = Template::where('name', 'Sage Gold AI')->firstOrFail();
        $response->assertRedirect(route('admin.templates.edit', $template));

        $v1 = $template->currentVersion;
        $this->assertStringNotContainsString('<script', strtolower((string) $v1->html));
        $this->assertStringNotContainsString('behavior', strtolower((string) $v1->css));
        $this->assertStringContainsString('data-block="rsvp"', (string) $v1->html);

        // 2. Revisi via Chat AI (token baru invitation.greeting otomatis tersinkron ke fields)
        $this->actingAs($editor)
            ->post(route('admin.templates.revise-ai', $template), [
                'instruction' => 'Ubah warna menjadi emas dan tambah salam pembuka',
            ])
            ->assertRedirect(route('admin.templates.edit', $template));

        $v1->refresh();
        $this->assertStringContainsString('#c59d5f', (string) $v1->css);
        $fieldKeys = collect($v1->fields)->pluck('key')->all();
        $this->assertContains('invitation.greeting', $fieldKeys);

        // 3. Preview & Publish
        $this->actingAs($editor)
            ->get(route('admin.templates.preview', $template))
            ->assertOk()
            ->assertSee('Rina &amp; Budi', false);

        $this->actingAs($editor)
            ->post(route('admin.templates.publish', $template))
            ->assertRedirect(route('admin.templates.edit', $template));

        $this->assertSame(TemplateStatus::Published, $template->fresh()->status);

        // 4. Edit setelah publish membuat versi baru (v2) agar v1 tetap stabil
        $this->actingAs($editor)
            ->put(route('admin.templates.update', $template), [
                'name' => 'Sage Gold AI',
                'category' => 'wedding',
                'design_style' => 'luxury',
                'html' => '<div class="tpl-wrapper"><h1>{{couple.names}} v2</h1></div>',
                'css' => '.tpl-wrapper { color: #111; }',
            ])
            ->assertRedirect(route('admin.templates.edit', $template));

        $this->assertSame(2, $template->versions()->count());
    }
}

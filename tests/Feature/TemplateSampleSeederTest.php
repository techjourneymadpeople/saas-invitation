<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\TemplateSampleSeeder;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateSampleSeederTest extends TestCase
{
    public function test_sample_seeder_is_idempotent_and_creates_three_complete_templates(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $this->seed(TemplateSampleSeeder::class);

        $slugs = ['klasik-emas', 'modern-minimalis', 'islami-zamrud'];
        $this->assertSame(3, Template::whereIn('slug', $slugs)->count());

        $requiredBlocks = ['cover', 'countdown', 'sessions', 'gallery', 'rsvp', 'wishes', 'gift', 'map', 'music'];

        foreach ($slugs as $slug) {
            $template = Template::where('slug', $slug)->first();
            $this->assertNotNull($template);
            $this->assertSame(TemplateStatus::Published, $template->status);

            $version = $template->currentVersion;
            $this->assertNotNull($version);
            $this->assertNotNull($version->published_at);
            $this->assertNotEmpty($version->project_data);
            $this->assertNotEmpty($version->fields);

            foreach ($requiredBlocks as $block) {
                $this->assertStringContainsString(
                    'data-block="'.$block.'"',
                    (string) $version->html,
                    "Template '{$slug}' harus memiliki blok dinamis '{$block}'."
                );
            }

            $fieldKeys = collect($version->fields)->pluck('key')->all();
            $this->assertContains('couple.names', $fieldKeys);
            $this->assertContains('couple.photo', $fieldKeys);
            $this->assertContains('event.title', $fieldKeys);
            $this->assertContains('event.starts_at', $fieldKeys);
            $this->assertContains('guest.name', $fieldKeys);
        }
    }

    public function test_sample_templates_render_preview_at_360px_and_390px_viewports(): void
    {
        $this->seed(TemplateSampleSeeder::class);

        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('super-admin');

        $template = Template::where('slug', 'klasik-emas')->firstOrFail();

        $preview360 = $this->actingAs($admin)->get(route('admin.templates.preview', [$template, 'width' => 360]));
        $preview360->assertStatus(200);
        $preview360->assertSee('max-width: 360px', false);
        $preview360->assertSee('overflow-x-hidden');
        $preview360->assertSee('Rina &amp; Budi', false);

        $preview390 = $this->actingAs($admin)->get(route('admin.templates.preview', [$template, 'width' => 390]));
        $preview390->assertStatus(200);
        $preview390->assertSee('max-width: 390px', false);
        $preview390->assertSee('Rina &amp; Budi', false);
    }
}

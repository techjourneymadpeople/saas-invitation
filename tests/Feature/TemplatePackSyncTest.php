<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\TemplateStatus;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplatePackSyncService;
use Database\Seeders\RolePermissionSeeder;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TemplatePackSyncTest extends TestCase
{
    use CreatesTenantUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_artisan_templates_sync_registers_blade_packs_and_fields_into_gallery(): void
    {
        $this->artisan('templates:sync')
            ->assertExitCode(0);

        $classic = Template::where('slug', 'classic-gold')->with('currentVersion')->first();
        $minimal = Template::where('slug', 'modern-minimalist')->with('currentVersion')->first();
        $islami = Template::where('slug', 'islami-serenity')->with('currentVersion')->first();

        $this->assertNotNull($classic);
        $this->assertNotNull($minimal);
        $this->assertNotNull($islami);

        $this->assertSame(TemplateStatus::Published, $classic->status);
        $this->assertSame('blade', $classic->currentVersion->project_data['driver'] ?? null);
        $this->assertSame('templates.packs.classic-gold.index', $classic->currentVersion->project_data['view'] ?? null);
        $this->assertNotEmpty($classic->currentVersion->fields);

        // Demo page renders Blade pack with sample data
        $this->get(route('marketing.templates.demo', $classic->slug))
            ->assertStatus(200)
            ->assertSee('Rina & Budi')
            ->assertSee('Mode Demo (Data Contoh)');
    }

    public function test_public_invitation_renders_blade_template_pack(): void
    {
        app(TemplatePackSyncService::class)->sync();

        $template = Template::where('slug', 'classic-gold')->firstOrFail();

        ['tenant' => $tenant] = $this->createTenantWithUser();

        $event = Event::create([
            'tenant_id' => $tenant->id,
            'name' => 'Resepsi Dinda & Raka',
            'type' => EventType::Wedding,
            'slug' => 'resepsi-dinda-raka',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);

        Invitation::create([
            'tenant_id' => $tenant->id,
            'event_id' => $event->id,
            'template_version_id' => $template->current_version_id,
            'title' => 'Undangan Dinda & Raka',
            'slug' => 'dinda-raka-blade',
            'content' => [
                'couple' => [
                    'names' => 'Dinda & Raka',
                ],
                'event' => [
                    'title' => 'Akad & Resepsi',
                ],
            ],
            'is_published' => true,
        ]);

        $this->get('/dinda-raka-blade')
            ->assertStatus(200)
            ->assertSee('Dinda & Raka')
            ->assertSee('Akad & Resepsi');
    }

    public function test_admin_templates_hides_grapesjs_builder_button_by_default(): void
    {
        app(TemplatePackSyncService::class)->sync();

        $template = Template::where('slug', 'classic-gold')->firstOrFail();

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->get(route('admin.templates.index'))
            ->assertStatus(200)
            ->assertSee('Sinkronkan Template Pack')
            ->assertDontSee('>Builder<', false);

        $this->actingAs($admin)
            ->get(route('admin.templates.edit', $template))
            ->assertStatus(200)
            ->assertDontSee('Buka Builder');

        $this->actingAs($admin)
            ->get(route('admin.templates.builder', $template))
            ->assertStatus(404);
    }
}

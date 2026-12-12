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
use Illuminate\Support\Facades\Storage;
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

    public function test_artisan_templates_sync_registers_html_packs_and_fields_into_gallery(): void
    {
        Storage::fake('public');

        $this->artisan('templates:sync')
            ->assertExitCode(0);

        $classic = Template::where('slug', 'classic-gold')->with('currentVersion')->first();
        $minimal = Template::where('slug', 'modern-minimalist')->with('currentVersion')->first();
        $islami = Template::where('slug', 'islami-serenity')->with('currentVersion')->first();

        $this->assertNotNull($classic);
        $this->assertNotNull($minimal);
        $this->assertNotNull($islami);

        $this->assertSame(TemplateStatus::Published, $classic->status);
        $this->assertSame('html_pack', $classic->currentVersion->project_data['driver'] ?? null);
        $this->assertNotEmpty($classic->currentVersion->fields);

        Storage::disk('public')->assertExists('template-packs/classic-gold/v1/css/style.css');
        Storage::disk('public')->assertExists('template-packs/classic-gold/v1/js/main.js');

        // Demo page renders HTML pack with sample data
        $this->get(route('marketing.templates.demo', $classic->slug))
            ->assertStatus(200)
            ->assertSee('Rina & Budi')
            ->assertSee('Mode Demo (Data Contoh)')
            ->assertSee('/storage/template-packs/classic-gold/v1/js/main.js', false);
    }

    public function test_public_invitation_renders_html_template_pack_and_admin_preview(): void
    {
        Storage::fake('public');
        app(TemplatePackSyncService::class)->sync();

        $template = Template::where('slug', 'classic-gold')->firstOrFail();

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->get(route('admin.templates.preview', $template))
            ->assertStatus(200)
            ->assertSee('Rina & Budi')
            ->assertSee('Pratinjau:');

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
            'slug' => 'dinda-raka-html-pack',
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

        $this->get('/dinda-raka-html-pack')
            ->assertStatus(200)
            ->assertSee('Dinda & Raka')
            ->assertSee('Akad & Resepsi')
            ->assertSee('id="invitation-data"', false);
    }
}

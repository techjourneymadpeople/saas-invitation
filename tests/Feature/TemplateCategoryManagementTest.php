<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TemplateCategorySeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateCategoryManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(TemplateCategorySeeder::class);
    }

    public function test_template_category_seeder_is_idempotent_with_6_events_and_7_styles(): void
    {
        $this->seed(TemplateCategorySeeder::class);

        $this->assertSame(6, TemplateCategory::where('group', TemplateCategory::GROUP_EVENT)->count());
        $this->assertSame(7, TemplateCategory::where('group', TemplateCategory::GROUP_STYLE)->count());

        $this->assertDatabaseHas('template_categories', [
            'group' => TemplateCategory::GROUP_EVENT,
            'slug' => 'engagement-shower',
        ]);
        $this->assertDatabaseHas('template_categories', [
            'group' => TemplateCategory::GROUP_STYLE,
            'slug' => 'no-photo',
        ]);
    }

    public function test_admin_can_crud_dynamic_template_categories_and_non_privileged_is_forbidden(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        $regularUser = User::factory()->create();
        $regularUser->assignRole('user');

        $this->actingAs($regularUser)
            ->get(route('admin.template-categories.index'))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.template-categories.index'))
            ->assertStatus(200)
            ->assertSee('Pernikahan (Wedding)')
            ->assertSee('Minimalis / Clean');

        $this->actingAs($admin)
            ->post(route('admin.template-categories.store'), [
                'group' => TemplateCategory::GROUP_STYLE,
                'name' => 'Botanical Modern',
                'slug' => 'botanical-modern',
                'sort' => 8,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.template-categories.index'));

        $created = TemplateCategory::where('slug', 'botanical-modern')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.template-categories.update', $created), [
                'name' => 'Botanical & Floral',
                'slug' => 'botanical-modern',
                'sort' => 9,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.template-categories.index'));

        $this->assertSame('Botanical & Floral', $created->fresh()->name);
    }

    public function test_template_creation_validates_against_dynamic_categories_and_public_gallery_filters(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        // Kategori & gaya tidak terdaftar ditolak
        $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'name' => 'Template Tidak Valid',
                'category' => 'kategori-ngawur',
                'design_style' => 'gaya-ngawur',
            ])
            ->assertSessionHasErrors(['category', 'design_style']);

        // Kategori & gaya valid diterima
        $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'name' => 'Template Khitan Minimalis',
                'category' => 'khitan',
                'design_style' => 'minimalist',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('templates', [
            'name' => 'Template Khitan Minimalis',
            'category' => 'khitan',
            'design_style' => 'minimalist',
        ]);

        // Buat 2 template terbit untuk uji filter ganda di galeri publik /template
        $this->createPublishedTemplate([
            'name' => 'Klasik Emas Nusantara',
            'slug' => 'classic-gold',
            'category' => 'wedding',
            'design_style' => 'luxury',
        ]);
        $this->createPublishedTemplate([
            'name' => 'Islami Serenity',
            'slug' => 'islami-serenity',
            'category' => 'wedding',
            'design_style' => 'islami-syari',
        ]);

        $this->get(route('marketing.templates', ['category' => 'wedding', 'design_style' => 'islami-syari']))
            ->assertStatus(200)
            ->assertSee('Islami Serenity')
            ->assertSee('Pernikahan (Wedding)')
            ->assertDontSee('Klasik Emas Nusantara');
    }
}

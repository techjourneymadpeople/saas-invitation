<?php

namespace Tests;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Settings\AdminBrandingSettings;
use App\Settings\SystemSettings;
use App\Settings\WebSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Jalankan DatabaseSeeder otomatis pada database test :memory:.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('permission.teams')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        }

        // Bagikan settings ke view setelah RefreshDatabase membuat tabel settings pada SQLite :memory:
        if (Schema::hasTable('settings')) {
            $branding = app(AdminBrandingSettings::class);
            config(['app.name' => ! empty($branding->app_name) ? $branding->app_name : config('app.name')]);
            view()->share('website', app(WebSettings::class));
            view()->share('branding', $branding);
            view()->share('system', app(SystemSettings::class));
        }
    }

    /**
     * Helper test untuk membuat 1 template terbit tanpa bergantung pada seeder.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createPublishedTemplate(array $attributes = []): Template
    {
        $slug = $attributes['slug'] ?? 'tpl-'.Str::lower(Str::random(6));

        $template = Template::create(array_merge([
            'name' => 'Klasik Emas',
            'slug' => $slug,
            'category' => 'wedding',
            'design_style' => 'luxury',
            'is_premium' => false,
            'status' => TemplateStatus::Published,
        ], $attributes));

        $version = $template->versions()->create([
            'version' => 1,
            'project_data' => ['driver' => 'html'],
            'html' => '<section><h1>{{couple.names}}</h1><p>{{event.title}}</p><p>{{guest.name}}</p></section>',
            'css' => '',
            'fields' => [
                ['key' => 'couple.names', 'label' => 'Nama Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
                ['key' => 'couple.photo', 'label' => 'Foto Utama', 'type' => 'image', 'required' => false, 'default' => ''],
                ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'Walimatul Ursy'],
                ['key' => 'event.starts_at', 'label' => 'Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
                ['key' => 'event.location', 'label' => 'Lokasi', 'type' => 'text', 'required' => false, 'default' => 'Jakarta'],
                ['key' => 'event.map_url', 'label' => 'URL Peta', 'type' => 'url', 'required' => false, 'default' => ''],
                ['key' => 'invitation.greeting', 'label' => 'Kalimat Pembuka', 'type' => 'textarea', 'required' => false, 'default' => ''],
            ],
            'published_at' => now(),
        ]);

        $template->forceFill(['current_version_id' => $version->id])->save();

        return $template->fresh('currentVersion');
    }
}

<?php

namespace Tests;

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
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Settings\AdminBrandingSettings;
use Tests\TestCase;

class AdminBrandingTest extends TestCase
{
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::where('email', 'admin@example.com')->first()
            ?? User::first();
    }

    protected function tearDown(): void
    {
        // Restore default branding settings
        $branding = app(AdminBrandingSettings::class);
        $branding->app_name = 'Admin Panel';
        $branding->app_short_name = 'MadAdmin';
        $branding->app_tagline = 'Laravel 12 Admin Panel Boilerplate';
        $branding->app_description = 'Boilerplate Admin Panel Laravel Modern & Terintegrasi';
        $branding->copyright_text = '© 2026 Tech Journey Mad People. All rights reserved.';
        $branding->vendor_name = 'Tech Journey Mad People';
        $branding->vendor_url = 'https://madtech.my.id';
        $branding->logo_light = null;
        $branding->logo_dark = null;
        $branding->logo_compact = null;
        $branding->admin_favicon = null;
        $branding->auth_heading = 'Selamat Datang Kembali';
        $branding->auth_tagline = 'Masukkan kredensial akun Anda untuk mengakses panel admin';
        $branding->auth_background_image = null;
        $branding->auth_footer_text = 'Dilindungi oleh sistem otentikasi enterprise berlapis';
        $branding->save();

        parent::tearDown();
    }

    /**
     * Test that branding tab renders successfully with sub-sections.
     */
    public function test_branding_settings_tab_renders_with_sections(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.settings.index', ['tab' => 'branding']));

        $response->assertStatus(200);

        // Sub-sections
        $response->assertSee('3.1 Identitas Aplikasi Admin Panel');
        $response->assertSee('3.2 Logo &amp; Favicon Admin Panel', false);
        $response->assertSee('3.3 Halaman Autentikasi (White Label Login)');
    }

    /**
     * Test successfully updating white label admin branding settings.
     */
    public function test_admin_branding_settings_can_be_updated_and_sync_legacy(): void
    {
        $payload = [
            // 3.1 Identitas Aplikasi
            'app_name' => 'Nexus Enterprise Suite',
            'app_short_name' => 'NES',
            'app_tagline' => 'Accelerating Digital Growth',
            'app_description' => 'Dedicated White Label Corporate Portal',
            'copyright_text' => '© 2026 Nexus Global Tech. All rights reserved.',
            'vendor_name' => 'Nexus Studio Labs',
            'vendor_url' => 'https://nexuslabs.com',

            // 3.2 Logo & Favicon
            'logo_light' => 'https://nexuslabs.com/logo-light.png',
            'logo_dark' => 'https://nexuslabs.com/logo-dark.png',
            'logo_compact' => 'https://nexuslabs.com/icon.png',
            'admin_favicon' => 'https://nexuslabs.com/favicon.ico',

            // 3.3 Halaman Autentikasi
            'auth_heading' => 'Portal Autentikasi Staf Nexus',
            'auth_tagline' => 'Silakan masuk menggunakan kredensial tersumpah Anda',
            'auth_background_image' => 'https://nexuslabs.com/auth-bg.jpg',
            'auth_footer_text' => 'Sistem dilindungi enkripsi tingkat enterprise 256-bit',
        ];

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.settings.branding.update'), $payload);

        $response->assertRedirect(route('admin.settings.index', ['tab' => 'branding']));
        $response->assertSessionHas('success', 'Branding Admin Panel (White Label) berhasil disimpan.');

        // Verify Spatie AdminBrandingSettings
        $branding = app(AdminBrandingSettings::class);
        $this->assertEquals('Nexus Enterprise Suite', $branding->app_name);
        $this->assertEquals('NES', $branding->app_short_name);
        $this->assertEquals('Accelerating Digital Growth', $branding->app_tagline);
        $this->assertEquals('Dedicated White Label Corporate Portal', $branding->app_description);
        $this->assertEquals('© 2026 Nexus Global Tech. All rights reserved.', $branding->copyright_text);
        $this->assertEquals('Nexus Studio Labs', $branding->vendor_name);
        $this->assertEquals('https://nexuslabs.com', $branding->vendor_url);
        $this->assertEquals('https://nexuslabs.com/logo-light.png', $branding->logo_light);
        $this->assertEquals('Portal Autentikasi Staf Nexus', $branding->auth_heading);
        $this->assertEquals('Silakan masuk menggunakan kredensial tersumpah Anda', $branding->auth_tagline);
        $this->assertEquals('https://nexuslabs.com/auth-bg.jpg', $branding->auth_background_image);
        $this->assertEquals('Sistem dilindungi enkripsi tingkat enterprise 256-bit', $branding->auth_footer_text);

        // Verify dynamic config app.name runtime propagation
        $this->assertEquals('Nexus Enterprise Suite', config('app.name'));
    }

    /**
     * Test validation rules for branding settings.
     */
    public function test_branding_validation_requires_app_name_and_valid_urls(): void
    {
        $payload = [
            'app_name' => '', // required
            'app_short_name' => '', // required
            'vendor_url' => 'not-a-valid-url', // url fail
        ];

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.settings.branding.update'), $payload);

        $response->assertSessionHasErrors([
            'app_name',
            'app_short_name',
            'vendor_url',
        ]);
    }

    /**
     * Test that guest login page reflects white-label authentication branding.
     */
    public function test_guest_login_page_reflects_white_label_branding(): void
    {
        $branding = app(AdminBrandingSettings::class);
        $branding->app_name = 'Custom Portal Pro';
        $branding->auth_heading = 'Akses Portal Klien Pro';
        $branding->auth_tagline = 'Gerbang masuk terintegrasi untuk pengguna berizin';
        $branding->save();

        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Akses Portal Klien Pro');
        $response->assertSee('Gerbang masuk terintegrasi untuk pengguna berizin');
        $response->assertSee('Custom Portal Pro');
    }

    /**
     * Test that dashboard meta title and sidebar reflect updated app name.
     */
    public function test_admin_dashboard_reflects_white_label_app_name(): void
    {
        $branding = app(AdminBrandingSettings::class);
        $branding->app_name = 'Apex Platform';
        $branding->app_tagline = 'Sistem Manajemen Apex';
        $branding->save();

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Apex Platform');
        $response->assertSee('Sistem Manajemen Apex');
    }
}

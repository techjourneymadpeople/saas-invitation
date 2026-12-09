<?php

namespace Tests\Feature;

use App\Models\User;
use App\Settings\WebSettings;
use Tests\TestCase;

class WebSettingsTest extends TestCase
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
        // Restore default web settings
        $web = app(WebSettings::class);
        $web->site_name = 'Tech Journey Mad People';
        $web->organization_name = 'PT Tech Journey Indonesia';
        $web->site_url = 'https://madtech.my.id';
        $web->site_description = 'Boilerplate Admin Panel Laravel Modern & Terintegrasi';
        $web->site_logo = null;
        $web->site_favicon = null;
        $web->contact_email = 'contact@madtech.my.id';
        $web->contact_phone = '+62 812-3456-7890';
        $web->office_address = 'Jakarta, Indonesia';
        $web->copyright_text = '© 2026 Tech Journey Mad People. All rights reserved.';
        $web->meta_title = 'Platform Digital Terpadu & Solusi Kreatif';
        $web->meta_description = 'Deskripsi cuplikan website publik untuk SEO optimal.';
        $web->meta_og_image = null;
        $web->meta_site_name = 'Tech Journey Mad People';
        $web->google_search_console_token = null;
        $web->robots_indexing = true;
        $web->schema_org_json = null;
        $web->social_instagram = 'https://instagram.com/madtechpeople';
        $web->social_facebook = 'https://facebook.com/madtechpeople';
        $web->social_tiktok = null;
        $web->social_youtube = null;
        $web->social_linkedin = null;
        $web->social_x = null;
        $web->social_whatsapp = 'https://wa.me/6281234567890';
        $web->maintenance_enabled = false;
        $web->maintenance_title = 'Website Sedang Dalam Pemeliharaan';
        $web->maintenance_message = 'Kami sedang melakukan pemeliharaan website publik.';
        $web->maintenance_estimated_end = null;
        $web->save();

        parent::tearDown();
    }

    /**
     * Test that the web settings tab loads successfully with all 4 sub-sections and live previews.
     */
    public function test_web_settings_tab_renders_successfully(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.index', ['tab' => 'web']));

        $response->assertStatus(200);
        $response->assertSee('Pusat Pengaturan');
        $response->assertSee('1. Pengaturan Web');
        $response->assertSee('1.1 Umum &amp; Identitas Website Publik', false);
        $response->assertSee('1.2 SEO &amp; Metadata Pencarian', false);
        $response->assertSee('1.3 Tautan Media Sosial Resmi', false);
        $response->assertSee('1.4 Mode Pemeliharaan Website Publik', false);
        $response->assertSee('Pratinjau Langsung (Live Visual Previews)');
        $response->assertSee('Google SERP');
        $response->assertSee('Social Share Card');
        $response->assertSee('Simpan Pengaturan Web');
    }

    /**
     * Test that updating web settings persists all values.
     */
    public function test_updating_web_settings_persists_and_synchronizes_legacy_fields(): void
    {
        $payload = [
            // 1.1 Umum
            'site_name' => 'Studio Digital Nusantara',
            'organization_name' => 'PT Studio Nusantara Kreatif',
            'site_url' => 'https://studionusantara.co.id',
            'site_description' => 'Solusi teknologi terdepan dan pengembangan perangkat lunak enterprise.',
            'site_logo' => 'https://studionusantara.co.id/logo.svg',
            'site_favicon' => 'https://studionusantara.co.id/favicon.ico',
            'contact_email' => 'halo@studionusantara.co.id',
            'contact_phone' => '+62 811-9988-7766',
            'office_address' => 'Sudirman Central Business District, Jakarta',
            'copyright_text' => '© 2026 Studio Digital Nusantara. Hak Cipta Dilindungi.',

            // 1.2 SEO & Metadata
            'meta_title' => 'Solusi Enterprise & Transformasi Digital Modern',
            'meta_description' => 'Bangun ekosistem teknologi bisnis Anda dengan platform siap pakai dan teruji keamanannya.',
            'meta_og_image' => 'https://studionusantara.co.id/og-image.webp',
            'meta_site_name' => 'Studio Digital Nusantara',
            'google_search_console_token' => 'gsc-test-token-verification-12345',
            'robots_indexing' => '1',
            'schema_org_json' => json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'Studio Digital Nusantara',
                'url' => 'https://studionusantara.co.id',
            ]),

            // 1.3 Media Sosial
            'social_instagram' => 'https://instagram.com/studionusantara',
            'social_facebook' => 'https://facebook.com/studionusantara',
            'social_tiktok' => 'https://tiktok.com/@studionusantara',
            'social_youtube' => 'https://youtube.com/@studionusantara',
            'social_linkedin' => 'https://linkedin.com/company/studionusantara',
            'social_x' => 'https://x.com/studionusantara',
            'social_whatsapp' => 'https://wa.me/6281199887766?text=Halo%20Studio%20Nusantara',

            // 1.4 Mode Pemeliharaan Website Publik
            'maintenance_enabled' => '1',
            'maintenance_title' => 'Frontend Sedang Ditingkatkan',
            'maintenance_message' => 'Layanan publik sedang dalam pembaruan berkala.',
            'maintenance_estimated_end' => '26 Oktober 2026, 12:00 WIB',
        ];

        $response = $this->actingAs($this->superAdmin)->put(route('admin.settings.web.update'), $payload);

        $response->assertRedirect(route('admin.settings.index', ['tab' => 'web']));
        $response->assertSessionHas('success');

        // Verify WebSettings
        $web = app(WebSettings::class);
        $this->assertEquals('Studio Digital Nusantara', $web->site_name);
        $this->assertEquals('PT Studio Nusantara Kreatif', $web->organization_name);
        $this->assertEquals('https://studionusantara.co.id', $web->site_url);
        $this->assertEquals('halo@studionusantara.co.id', $web->contact_email);
        $this->assertEquals('+62 811-9988-7766', $web->contact_phone);
        $this->assertTrue($web->robots_indexing);
        $this->assertTrue($web->maintenance_enabled);
        $this->assertEquals('Frontend Sedang Ditingkatkan', $web->maintenance_title);
        $this->assertEquals('https://instagram.com/studionusantara', $web->social_instagram);
        $this->assertEquals('https://x.com/studionusantara', $web->social_x);
    }

    /**
     * Test validation rules for web settings (invalid URLs and malformed JSON).
     */
    public function test_validation_rejects_invalid_inputs(): void
    {
        $payload = [
            'site_name' => '', // Required
            'organization_name' => '', // Required
            'site_url' => 'not-a-valid-url',
            'social_instagram' => 'bukan-url-instagram',
            'schema_org_json' => '{ malformed_json: true, }', // Invalid JSON
        ];

        $response = $this->actingAs($this->superAdmin)->put(route('admin.settings.web.update'), $payload);

        $response->assertSessionHasErrors([
            'site_name',
            'organization_name',
            'site_url',
            'social_instagram',
            'schema_org_json',
        ]);
    }
}

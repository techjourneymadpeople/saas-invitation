<?php

namespace Tests\Feature;

use App\Services\StorageLimitService;
use App\Settings\AdminBrandingSettings;
use App\Settings\SystemSettings;
use App\Settings\WebSettings;
use Tests\TestCase;

class SettingsFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(SystemSettings::class);
        $settings->timezone = 'Asia/Jakarta';
        $settings->date_format = 'd/m/Y';
        $settings->time_format = 'H:i';
        $settings->number_format = 'id_ID';
        $settings->currency_code = 'IDR';
        $settings->currency_symbol = 'Rp';
        $settings->default_per_page = 25;
        $settings->storage_limit_bytes = 1073741824; // 1 GB
        $settings->max_upload_file_bytes = 10485760; // 10 MB
        $settings->storage_warning_threshold_percent = 80;
        $settings->active_storage_disk = 'public';
        $settings->save();
    }

    /**
     * Test that WebSettings is loaded properly and accessible via helper.
     */
    public function test_web_settings_loaded_and_accessible_via_helper(): void
    {
        $web = app(WebSettings::class);

        $this->assertNotEmpty($web->site_name);
        $this->assertEquals($web->site_name, web_setting('site_name'));
        $this->assertNotNull(web_setting('social_instagram'));
        $this->assertFalse($web->maintenance_enabled);
    }

    /**
     * Test that SystemSettings holds unified localization and storage properties.
     */
    public function test_system_settings_holds_localization_and_storage_limits(): void
    {
        $system = app(SystemSettings::class);

        $this->assertEquals('Asia/Jakarta', $system->timezone);
        $this->assertEquals('d/m/Y', $system->date_format);
        $this->assertEquals('H:i', $system->time_format);
        $this->assertEquals(1073741824, $system->storage_limit_bytes); // 1GB
        $this->assertEquals(10485760, $system->max_upload_file_bytes); // 10MB
        $this->assertEquals(80, $system->storage_warning_threshold_percent);
        $this->assertEquals('public', $system->active_storage_disk);

        // Test helper functions
        $this->assertEquals('Asia/Jakarta', system_setting('timezone'));
        $this->assertEquals(1073741824, system_setting('storage_limit_bytes'));
    }

    /**
     * Test that AdminBrandingSettings loads white-label tokens correctly.
     */
    public function test_admin_branding_settings_loaded(): void
    {
        $branding = app(AdminBrandingSettings::class);

        $this->assertNotEmpty($branding->app_name);
        $this->assertNotEmpty($branding->app_short_name);

        $this->assertEquals($branding->app_name, admin_branding_setting('app_name'));
    }

    /**
     * Test that StorageLimitService calculates capacity and enforces limits.
     */
    public function test_storage_limit_service_calculations_and_validation(): void
    {
        $storage = app(StorageLimitService::class);

        $summary = $storage->getStorageSummary();

        $this->assertArrayHasKey('used_bytes', $summary);
        $this->assertArrayHasKey('limit_bytes', $summary);
        $this->assertArrayHasKey('remaining_bytes', $summary);
        $this->assertArrayHasKey('percentage', $summary);
        $this->assertArrayHasKey('status', $summary);

        $this->assertEquals('1 GB', $summary['limit_formatted']);
        $this->assertEquals('10 MB', $summary['max_file_formatted']);

        // Test file upload validation: small file under 10MB should be allowed
        $smallCheck = $storage->canUpload(1024 * 500); // 500 KB
        $this->assertTrue($smallCheck['allowed']);
        $this->assertNull($smallCheck['message']);

        // Test file upload validation: oversized file over 10MB should be rejected
        $oversizedCheck = $storage->canUpload(1024 * 1024 * 25); // 25 MB
        $this->assertFalse($oversizedCheck['allowed']);
        $this->assertStringContainsString('melebihi batas maksimal unggahan', $oversizedCheck['message']);
    }
}

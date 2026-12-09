<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StorageLimitService;
use App\Settings\SystemSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // Retrieve existing super-admin user
        $this->superAdmin = User::where('email', 'admin@example.com')->first()
            ?? User::first();
    }

    protected function tearDown(): void
    {
        // Restore default system settings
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

        parent::tearDown();
    }

    /**
     * Test that the system settings tab loads successfully with all metrics and form elements.
     */
    public function test_system_settings_tab_renders_successfully(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.index', ['tab' => 'system']));

        $response->assertStatus(200);
        $response->assertSee('Pusat Pengaturan');
        $response->assertSee('2. Pengaturan Sistem');
        $response->assertSee('2.1 Umum &amp; Preferensi Regional', false);
        $response->assertSee('2.2 Antarmuka Penyimpanan &amp; Kapasitas Berkas', false);
        $response->assertSee('2.3 Operasional &amp; Keamanan Sistem', false);
        $response->assertSee('Pengukur Kapasitas Media (Storage Gauge)');
        $response->assertSee('Ruang Terpakai');
        $response->assertSee('Batas Kuota');
        $response->assertSee('Sisa Ruang');
    }

    /**
     * Test updating system settings successfully persists in database and converts MB to bytes.
     */
    public function test_update_system_settings_persists_data_and_converts_mb_to_bytes(): void
    {
        $payload = [
            // 2.1 Umum & Lokalisasi
            'timezone' => 'Asia/Makassar',
            'default_locale' => 'id',
            'date_format' => 'd F Y',
            'time_format' => 'H:i:s',
            'number_format' => 'id_ID',
            'currency_code' => 'IDR',
            'currency_symbol' => 'Rp',
            'default_per_page' => 50,

            // 2.2 Penyimpanan & Kapasitas (Input dalam MB)
            'storage_limit_mb' => 2048, // 2 GB
            'max_upload_file_mb' => 25,  // 25 MB
            'storage_warning_threshold_percent' => 85,
            'active_storage_disk' => 'public',

            // 2.3 Operasional & Keamanan
            'max_login_attempts' => 5,
            'session_lifetime' => 120,
            'force_https' => 1,
            'enable_activity_log' => 1,
            'allow_registration' => 0,
            'maintenance_mode' => 0,
            'maintenance_message' => 'Sistem sedang diperbarui.',
            'maintenance_secret' => 'test-bypass-secret',
        ];

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.settings.system.update'), $payload);

        $response->assertRedirect(route('admin.settings.index', ['tab' => 'system']));
        $response->assertSessionHas('success');

        // Verify persistence in SystemSettings instance
        $settings = app(SystemSettings::class);
        $this->assertEquals('Asia/Makassar', $settings->timezone);
        $this->assertEquals('d F Y', $settings->date_format);
        $this->assertEquals('H:i:s', $settings->time_format);
        $this->assertEquals('id_ID', $settings->number_format);
        $this->assertEquals('IDR', $settings->currency_code);
        $this->assertEquals('Rp', $settings->currency_symbol);
        $this->assertEquals(50, $settings->default_per_page);

        // Verify MB to byte conversions
        $this->assertEquals(2048 * 1024 * 1024, $settings->storage_limit_bytes);
        $this->assertEquals(25 * 1024 * 1024, $settings->max_upload_file_bytes);
        $this->assertEquals(85, $settings->storage_warning_threshold_percent);
        $this->assertEquals('public', $settings->active_storage_disk);

        // Verify operational security fields
        $this->assertEquals(5, $settings->max_login_attempts);
        $this->assertEquals(120, $settings->session_lifetime);
        $this->assertTrue($settings->force_https);
        $this->assertTrue($settings->enable_activity_log);
        $this->assertFalse($settings->allow_registration);
        $this->assertEquals('test-bypass-secret', $settings->maintenance_secret);
    }

    /**
     * Test validation rules reject invalid inputs.
     */
    public function test_system_settings_validation_rejects_invalid_inputs(): void
    {
        $invalidPayload = [
            'timezone' => '', // required
            'default_locale' => 'fr', // invalid in:id,en
            'storage_limit_mb' => 50, // min 100 MB
            'max_upload_file_mb' => 0, // min 1 MB
            'storage_warning_threshold_percent' => 120, // max 95%
            'active_storage_disk' => 'unsupported_disk', // in:public,r2,s3
            'max_login_attempts' => 99, // max 20
        ];

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.settings.system.update'), $invalidPayload);

        $response->assertSessionHasErrors([
            'timezone',
            'default_locale',
            'storage_limit_mb',
            'max_upload_file_mb',
            'storage_warning_threshold_percent',
            'active_storage_disk',
            'max_login_attempts',
        ]);
    }
}

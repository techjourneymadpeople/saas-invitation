<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminBrandingRequest;
use App\Http\Requests\Admin\UpdateLocalizationSettingRequest;
use App\Http\Requests\Admin\UpdateSystemSettingRequest;
use App\Http\Requests\Admin\UpdateWebSettingRequest;
use App\Services\StorageLimitService;
use App\Settings\AdminBrandingSettings;
use App\Settings\LocalizationSettings;
use App\Settings\SystemSettings;
use App\Settings\WebSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display settings page with tabs.
     */
    public function index(
        LocalizationSettings $localization,
        SystemSettings $system,
        WebSettings $website,
        AdminBrandingSettings $branding,
        StorageLimitService $storageLimitService
    ): View {
        $timezones = [
            'Asia/Jakarta' => 'Asia/Jakarta (WIB - UTC+7)',
            'Asia/Makassar' => 'Asia/Makassar (WITA - UTC+8)',
            'Asia/Jayapura' => 'Asia/Jayapura (WIT - UTC+9)',
            'Asia/Singapore' => 'Asia/Singapore (SGT - UTC+8)',
            'Asia/Kuala_Lumpur' => 'Asia/Kuala Lumpur (MYT - UTC+8)',
            'Asia/Bangkok' => 'Asia/Bangkok (ICT - UTC+7)',
            'Asia/Tokyo' => 'Asia/Tokyo (JST - UTC+9)',
            'UTC' => 'UTC (Universal Time Coordinated)',
            'America/New_York' => 'America/New York (EST/EDT)',
            'Europe/London' => 'Europe/London (GMT/BST)',
        ];

        $locales = [
            'id' => 'Bahasa Indonesia (id)',
            'en' => 'English (en)',
        ];

        $dateFormats = [
            'd/m/Y' => date('d/m/Y') . ' (d/m/Y - Standar Indonesia)',
            'd F Y' => date('d F Y') . ' (d F Y - Teks Lengkap)',
            'Y-m-d' => date('Y-m-d') . ' (Y-m-d - ISO Standard)',
            'd-m-Y' => date('d-m-Y') . ' (d-m-Y)',
            'l, d F Y' => date('l, d F Y') . ' (Hari, Tanggal Bulan Tahun)',
        ];

        $timeFormats = [
            'H:i' => date('H:i') . ' - 24 Jam (H:i)',
            'H:i:s' => date('H:i:s') . ' - 24 Jam dengan Detik (H:i:s)',
            'h:i A' => date('h:i A') . ' - 12 Jam AM/PM (h:i A)',
        ];

        $numberFormats = [
            'id_ID' => 'Indonesia — 1.234.567,89 (Titik ribuan, Koma desimal)',
            'en_US' => 'Internasional / US — 1,234,567.89 (Koma ribuan, Titik desimal)',
            'de_DE' => 'Eropa — 1 234 567,89 (Spasi ribuan, Koma desimal)',
        ];

        $currencies = [
            'IDR' => 'IDR - Rupiah Indonesia (Rp)',
            'USD' => 'USD - US Dollar ($)',
            'EUR' => 'EUR - Euro (€)',
            'SGD' => 'SGD - Singapore Dollar (S$)',
            'MYR' => 'MYR - Ringgit Malaysia (RM)',
            'GBP' => 'GBP - British Pound (£)',
            'JPY' => 'JPY - Japanese Yen (¥)',
            'AUD' => 'AUD - Australian Dollar (A$)',
        ];

        $perPageOptions = [
            10 => '10 baris per halaman',
            15 => '15 baris per halaman',
            25 => '25 baris per halaman (Direkomendasikan)',
            50 => '50 baris per halaman',
            100 => '100 baris per halaman',
        ];

        $storageLimitPresets = [
            512 => '512 MB',
            1024 => '1 GB (1.024 MB)',
            2048 => '2 GB (2.048 MB)',
            5120 => '5 GB (5.120 MB)',
            10240 => '10 GB (10.240 MB)',
            20480 => '20 GB (20.480 MB)',
        ];

        $maxUploadPresets = [
            2 => '2 MB per file',
            5 => '5 MB per file',
            10 => '10 MB per file (Standar Web)',
            20 => '20 MB per file',
            50 => '50 MB per file',
            100 => '100 MB per file',
        ];

        $storageDisks = [
            'public' => 'Penyimpanan Lokal (storage/app/public)',
            'r2' => 'Cloudflare R2 Object Storage (S3-Compatible)',
            's3' => 'Amazon Web Services S3',
        ];

        $daysOfWeek = [
            'monday' => 'Senin (Monday)',
            'sunday' => 'Minggu (Sunday)',
        ];

        // Storage metrics and calculations from StorageLimitService
        $storageSummary = $storageLimitService->getStorageSummary();
        $systemStorageLimitMb = (int) round($system->storage_limit_bytes / (1024 * 1024));
        $systemMaxUploadMb = (int) round($system->max_upload_file_bytes / (1024 * 1024));

        $systemInfo = [
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug') ? 'Aktif (True)' : 'Nonaktif (False)',
            'db_connection' => config('database.default'),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'filesystem_disk' => config('filesystems.default'),
            'server_time' => now()->format('d F Y, H:i:s T'),
        ];

        $isDown = app()->isDownForMaintenance();
        if ($system->maintenance_mode !== $isDown) {
            $system->maintenance_mode = $isDown;
            $system->save();
        }

        $bypassUrl = url($system->maintenance_secret ?: 'madtech-admin-bypass');

        return view('admin.settings.index', compact(
            'localization',
            'system',
            'website',
            'branding',
            'storageSummary',
            'systemStorageLimitMb',
            'systemMaxUploadMb',
            'storageLimitPresets',
            'maxUploadPresets',
            'storageDisks',
            'systemInfo',
            'timezones',
            'locales',
            'dateFormats',
            'timeFormats',
            'numberFormats',
            'currencies',
            'perPageOptions',
            'daysOfWeek',
            'isDown',
            'bypassUrl'
        ));
    }

    /**
     * Update Website (Pengaturan Web) Settings.
     */
    public function updateWeb(UpdateWebSettingRequest $request, WebSettings $website): RedirectResponse
    {
        $validated = $request->validated();

        // 1.1 Umum
        $website->site_name = $validated['site_name'];
        $website->organization_name = $validated['organization_name'];
        $website->site_url = $validated['site_url'] ?? null;
        $website->site_description = $validated['site_description'] ?? null;
        $website->site_logo = $validated['site_logo'] ?? null;
        $website->site_favicon = $validated['site_favicon'] ?? null;
        $website->contact_email = $validated['contact_email'] ?? null;
        $website->contact_phone = $validated['contact_phone'] ?? null;
        $website->office_address = $validated['office_address'] ?? null;
        $website->copyright_text = $validated['copyright_text'] ?? null;

        // 1.2 SEO & Metadata
        $website->meta_title = $validated['meta_title'] ?? null;
        $website->meta_description = $validated['meta_description'] ?? null;
        $website->meta_og_image = $validated['meta_og_image'] ?? null;
        $website->meta_site_name = $validated['meta_site_name'] ?? null;
        $website->google_search_console_token = $validated['google_search_console_token'] ?? null;
        $website->robots_indexing = $request->boolean('robots_indexing');
        $website->schema_org_json = $validated['schema_org_json'] ?? null;

        // 1.3 Media Sosial
        $website->social_instagram = $validated['social_instagram'] ?? null;
        $website->social_facebook = $validated['social_facebook'] ?? null;
        $website->social_tiktok = $validated['social_tiktok'] ?? null;
        $website->social_youtube = $validated['social_youtube'] ?? null;
        $website->social_linkedin = $validated['social_linkedin'] ?? null;
        $website->social_x = $validated['social_x'] ?? null;
        $website->social_whatsapp = $validated['social_whatsapp'] ?? null;

        // 1.4 Maintenance Website Publik
        $website->maintenance_enabled = $request->boolean('maintenance_enabled');
        $website->maintenance_title = $validated['maintenance_title'] ?? 'Website Sedang Dalam Pemeliharaan';
        $website->maintenance_message = $validated['maintenance_message'] ?? 'Kami sedang melakukan pemeliharaan website publik. Silakan kembali dalam beberapa saat.';
        $website->maintenance_estimated_end = $validated['maintenance_estimated_end'] ?? null;

        $website->save();

        $this->clearSettingsCache();

        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties(['tab' => 'web'])
            ->log('Pengaturan Website Publik berhasil diperbarui');

        return redirect()->route('admin.settings.index', ['tab' => 'web'])
            ->with('success', 'Pengaturan Web berhasil disimpan.');
    }

    /**
     * Update Localization Settings.
     */
    public function updateLocalization(UpdateLocalizationSettingRequest $request, LocalizationSettings $settings): RedirectResponse
    {
        $validated = $request->validated();

        $settings->timezone = $validated['timezone'];
        $settings->default_locale = $validated['default_locale'];
        $settings->date_format = $validated['date_format'];
        $settings->time_format = $validated['time_format'];
        $settings->currency = $validated['currency'];
        $settings->currency_symbol = $validated['currency_symbol'];
        $settings->first_day_of_week = $validated['first_day_of_week'];
        $settings->save();

        $this->clearSettingsCache();

        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties(['tab' => 'localization'])
            ->log('Pengaturan Regional & Lokalisasi berhasil diperbarui');

        return redirect()->route('admin.settings.index', ['tab' => 'localization'])
            ->with('success', 'Pengaturan Regional & Lokalisasi berhasil disimpan.');
    }

    /**
     * Update System & Maintenance Settings.
     */
    public function updateSystem(UpdateSystemSettingRequest $request, SystemSettings $settings): RedirectResponse
    {
        $validated = $request->validated();

        // 2.1 Umum & Lokalisasi
        $settings->timezone = $validated['timezone'];
        $settings->default_locale = $validated['default_locale'];
        $settings->date_format = $validated['date_format'];
        $settings->time_format = $validated['time_format'];
        $settings->number_format = $validated['number_format'];
        $settings->currency_code = strtoupper($validated['currency_code']);
        $settings->currency_symbol = $validated['currency_symbol'];
        $settings->default_per_page = (int) $validated['default_per_page'];

        // 2.2 Penyimpanan & Kapasitas (Konversi MB ke Bytes)
        $settings->storage_limit_bytes = (int) $validated['storage_limit_mb'] * 1024 * 1024;
        $settings->max_upload_file_bytes = (int) $validated['max_upload_file_mb'] * 1024 * 1024;
        $settings->storage_warning_threshold_percent = (int) $validated['storage_warning_threshold_percent'];
        $settings->active_storage_disk = $validated['active_storage_disk'];

        // Operasional & Keamanan
        $wasDown = app()->isDownForMaintenance();
        $shouldBeDown = $request->boolean('maintenance_mode');

        $settings->maintenance_mode = $shouldBeDown;
        $settings->maintenance_message = $validated['maintenance_message'] ?? 'Sistem sedang dalam pemeliharaan rutin. Kami akan segera kembali.';
        $settings->maintenance_secret = $validated['maintenance_secret'] ?: 'madtech-admin-bypass';
        $settings->allow_registration = $request->boolean('allow_registration');
        $settings->max_login_attempts = (int) $validated['max_login_attempts'];
        $settings->session_lifetime = (int) $validated['session_lifetime'];
        $settings->force_https = $request->boolean('force_https');
        $settings->enable_activity_log = $request->boolean('enable_activity_log');
        $settings->save();

        // Trigger Laravel native maintenance mode command
        try {
            if ($shouldBeDown && !$wasDown) {
                Artisan::call('down', array_filter([
                    '--secret' => $settings->maintenance_secret,
                    '--status' => 503,
                ]));
            } elseif (!$shouldBeDown && $wasDown) {
                Artisan::call('up');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Maintenance mode execution notice: ' . $e->getMessage());
        }

        $this->clearSettingsCache();

        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties([
                'tab' => 'system',
                'maintenance_mode' => $settings->maintenance_mode,
                'allow_registration' => $settings->allow_registration,
                'max_login_attempts' => $settings->max_login_attempts,
                'session_lifetime' => $settings->session_lifetime,
            ])
            ->log('Pengaturan Sistem & Pemeliharaan berhasil diperbarui');

        $statusMessage = $shouldBeDown
            ? 'Pengaturan Sistem disimpan. Mode Pemeliharaan saat ini AKTIF (Akses umum ditutup).'
            : 'Pengaturan Sistem berhasil disimpan.';

        return redirect()->route('admin.settings.index', ['tab' => 'system'])
            ->with('success', $statusMessage);
    }

    /**
     * Clear application caches on-demand.
     */
    public function clearCache(Request $request): RedirectResponse
    {
        $type = $request->input('type', 'all');

        try {
            switch ($type) {
                case 'cache':
                    Artisan::call('cache:clear');
                    $msg = 'Application Cache berhasil dibersihkan.';
                    break;
                case 'view':
                    Artisan::call('view:clear');
                    $msg = 'Blade View Cache berhasil dibersihkan.';
                    break;
                case 'route':
                    Artisan::call('route:clear');
                    $msg = 'Route Cache berhasil dibersihkan.';
                    break;
                case 'config':
                    Artisan::call('config:clear');
                    $msg = 'Config Cache berhasil dibersihkan.';
                    break;
                case 'settings':
                    $this->clearSettingsCache();
                    $msg = 'Spatie Settings Cache berhasil dibersihkan.';
                    break;
                case 'all':
                default:
                    Artisan::call('optimize:clear');
                    $this->clearSettingsCache();
                    $msg = 'Seluruh Cache Sistem & Framework berhasil dibersihkan dan dioptimalkan.';
                    break;
            }

            activity('settings')
                ->causedBy(auth()->user())
                ->event('updated')
                ->withProperties(['type' => $type])
                ->log("Cache sistem jenis '{$type}' berhasil dibersihkan");

            return redirect()->route('admin.settings.index', ['tab' => 'system'])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'system'])
                ->with('error', 'Gagal membersihkan cache: ' . $e->getMessage());
        }
    }

    /**
     * Update Admin Branding (White Label) Settings.
     */
    public function updateBranding(
        UpdateAdminBrandingRequest $request,
        AdminBrandingSettings $branding
    ): RedirectResponse {
        $validated = $request->validated();

        // 3.1 Identitas Aplikasi
        $branding->app_name = $validated['app_name'];
        $branding->app_short_name = $validated['app_short_name'];
        $branding->app_tagline = $validated['app_tagline'] ?? null;
        $branding->app_description = $validated['app_description'] ?? null;
        $branding->copyright_text = $validated['copyright_text'] ?? null;
        $branding->vendor_name = $validated['vendor_name'] ?? null;
        $branding->vendor_url = $validated['vendor_url'] ?? null;

        // 3.2 Logo & Favicon
        $branding->logo_light = $validated['logo_light'] ?? null;
        $branding->logo_dark = $validated['logo_dark'] ?? null;
        $branding->logo_compact = $validated['logo_compact'] ?? null;
        $branding->admin_favicon = $validated['admin_favicon'] ?? null;

        // 3.3 Halaman Autentikasi
        $branding->auth_heading = $validated['auth_heading'] ?? null;
        $branding->auth_tagline = $validated['auth_tagline'] ?? null;
        $branding->auth_background_image = $validated['auth_background_image'] ?? null;
        $branding->auth_footer_text = $validated['auth_footer_text'] ?? null;

        $branding->save();

        // Refresh dynamic configuration in runtime
        config(['app.name' => $branding->app_name]);
        $this->clearSettingsCache();

        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties(['tab' => 'branding'])
            ->log('Branding Admin Panel (White Label) berhasil diperbarui');

        return redirect()->route('admin.settings.index', ['tab' => 'branding'])
            ->with('success', 'Branding Admin Panel (White Label) berhasil disimpan.');
    }

    /**
     * Clear Spatie settings cache safely in both web and console contexts.
     */
    protected function clearSettingsCache(): void
    {
        try {
            if (app()->bound(\Spatie\LaravelSettings\Support\SettingsCacheFactory::class)) {
                $cacheFactory = app(\Spatie\LaravelSettings\Support\SettingsCacheFactory::class);
                foreach ($cacheFactory->all() as $settingsCache) {
                    $settingsCache->clear();
                }
            }
        } catch (\Throwable $e) {
            // Gracefully ignore if cache factory not available
        }
    }
}

<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SystemSettings extends Settings
{
    // 2.1 Umum & Lokalisasi
    public string $timezone;

    public string $default_locale;

    public string $date_format;

    public string $time_format;

    public string $number_format;

    public string $currency_code;

    public string $currency_symbol;

    public int $default_per_page;

    // Operasional & Keamanan
    public int $max_login_attempts;

    public int $session_lifetime;

    public bool $force_https;

    public bool $enable_activity_log;

    public bool $allow_registration;

    public bool $maintenance_mode;

    public ?string $maintenance_message;

    public ?string $maintenance_secret;

    // 2.2 Penyimpanan & Kapasitas
    public int $storage_limit_bytes;

    public int $max_upload_file_bytes;

    public int $storage_warning_threshold_percent;

    public string $active_storage_disk;

    // 2.3 Retensi Data Tamu
    public int $guest_retention_days;

    public int $guest_retention_warning_days;

    public static function group(): string
    {
        return 'system';
    }
}

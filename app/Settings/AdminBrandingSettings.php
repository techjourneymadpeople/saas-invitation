<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class AdminBrandingSettings extends Settings
{
    // 3.1 Identitas Aplikasi
    public string $app_name;

    public string $app_short_name;

    public ?string $app_tagline;

    public ?string $app_description;

    public ?string $copyright_text;

    public ?string $vendor_name;

    public ?string $vendor_url;

    // 3.2 Logo & Favicon
    public ?string $logo_light;

    public ?string $logo_dark;

    public ?string $logo_compact;

    public ?string $admin_favicon;

    // 3.3 Halaman Autentikasi
    public ?string $auth_heading;

    public ?string $auth_tagline;

    public ?string $auth_background_image;

    public ?string $auth_footer_text;

    public static function group(): string
    {
        return 'admin_branding';
    }
}

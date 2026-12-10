<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class WebSettings extends Settings
{
    // 1.1 Umum (Basic Website & Organization Info)
    public string $site_name;

    public string $organization_name;

    public ?string $site_url;

    public ?string $site_description;

    public ?string $site_logo;

    public ?string $site_favicon;

    public ?string $contact_email;

    public ?string $contact_phone;

    public ?string $office_address;

    public ?string $copyright_text;

    // 1.2 SEO & Metadata
    public ?string $meta_title;

    public ?string $meta_description;

    public ?string $meta_og_image;

    public ?string $meta_site_name;

    public ?string $google_search_console_token;

    public bool $robots_indexing;

    public ?string $schema_org_json;

    // 1.3 Media Sosial (Stored as full URL)
    public ?string $social_instagram;

    public ?string $social_facebook;

    public ?string $social_tiktok;

    public ?string $social_youtube;

    public ?string $social_linkedin;

    public ?string $social_x;

    public ?string $social_whatsapp;

    // 1.4 Maintenance Website (Public Website Maintenance)
    public bool $maintenance_enabled;

    public ?string $maintenance_title;

    public ?string $maintenance_message;

    public ?string $maintenance_estimated_end;

    public static function group(): string
    {
        return 'website';
    }
}

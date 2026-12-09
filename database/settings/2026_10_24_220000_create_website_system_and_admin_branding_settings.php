<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // ==========================================
        // 1. PENGATURAN WEB (Group: website)
        // ==========================================

        // 1.1 Umum
        $this->migrator->add('website.site_name', 'Tech Journey Mad People');
        $this->migrator->add('website.organization_name', 'Tech Journey Mad People');
        $this->migrator->add('website.site_url', 'https://madtech.my.id');
        $this->migrator->add('website.site_description', 'Portal resmi dan platform inovasi digital Tech Journey Mad People.');
        $this->migrator->add('website.site_logo', '/logo.svg');
        $this->migrator->add('website.site_favicon', '/favicon.ico');
        $this->migrator->add('website.contact_email', 'contact@madtech.my.id');
        $this->migrator->add('website.contact_phone', '+62 812-3456-7890');
        $this->migrator->add('website.office_address', 'Jakarta, Indonesia');
        $this->migrator->add('website.copyright_text', '© 2026 Tech Journey Mad People. Seluruh hak cipta dilindungi undang-undang.');

        // 1.2 SEO & Metadata
        $this->migrator->add('website.meta_title', 'Tech Journey Mad People — Empowering Digital Innovation');
        $this->migrator->add('website.meta_description', 'Boilerplate Admin Panel Laravel modern, enterprise, scalable, dan secure.');
        $this->migrator->add('website.meta_og_image', '/og-image.jpg');
        $this->migrator->add('website.meta_site_name', 'Tech Journey Mad People');
        $this->migrator->add('website.google_search_console_token', null);
        $this->migrator->add('website.robots_indexing', true);
        $this->migrator->add('website.schema_org_json', null);

        // 1.3 Media Sosial (URL)
        $this->migrator->add('website.social_instagram', 'https://instagram.com/madpeople');
        $this->migrator->add('website.social_facebook', 'https://facebook.com/madpeople');
        $this->migrator->add('website.social_tiktok', 'https://tiktok.com/@madpeople');
        $this->migrator->add('website.social_youtube', 'https://youtube.com/@madpeople');
        $this->migrator->add('website.social_linkedin', 'https://linkedin.com/company/madpeople');
        $this->migrator->add('website.social_x', 'https://x.com/madpeople');
        $this->migrator->add('website.social_whatsapp', 'https://wa.me/6281234567890');

        // 1.4 Maintenance Website Publik
        $this->migrator->add('website.maintenance_enabled', false);
        $this->migrator->add('website.maintenance_title', 'Website Sedang Dalam Pemeliharaan');
        $this->migrator->add('website.maintenance_message', 'Kami sedang melakukan peningkatan sistem website publik untuk memberikan pengalaman terbaik. Silakan kembali dalam beberapa saat.');
        $this->migrator->add('website.maintenance_estimated_end', null);


        // ==========================================
        // 2. PENGATURAN SISTEM (Group: system)
        // ==========================================

        // 2.1 Umum & Lokalisasi
        $this->migrator->add('system.timezone', 'Asia/Jakarta');
        $this->migrator->add('system.default_locale', 'id');
        $this->migrator->add('system.date_format', 'd/m/Y');
        $this->migrator->add('system.time_format', 'H:i');
        $this->migrator->add('system.number_format', 'id_ID');
        $this->migrator->add('system.currency_code', 'IDR');
        $this->migrator->add('system.currency_symbol', 'Rp');
        $this->migrator->add('system.default_per_page', 25);

        // 2.2 Penyimpanan & Kapasitas
        $this->migrator->add('system.storage_limit_bytes', 1073741824); // 1 GB
        $this->migrator->add('system.max_upload_file_bytes', 10485760);  // 10 MB
        $this->migrator->add('system.storage_warning_threshold_percent', 80); // 80%
        $this->migrator->add('system.active_storage_disk', 'public');


        // ==========================================
        // 3. BRANDING ADMIN PANEL (Group: admin_branding)
        // ==========================================

        // 3.1 Identitas Aplikasi
        $this->migrator->add('admin_branding.app_name', 'Admin Panel Tech Journey');
        $this->migrator->add('admin_branding.app_short_name', 'MadAdmin');
        $this->migrator->add('admin_branding.app_tagline', 'Empowering Digital Innovation');
        $this->migrator->add('admin_branding.app_description', 'Boilerplate Admin Panel Laravel modern berskala enterprise.');
        $this->migrator->add('admin_branding.copyright_text', '© 2026 Tech Journey Mad People');
        $this->migrator->add('admin_branding.vendor_name', 'Tech Journey Mad People');
        $this->migrator->add('admin_branding.vendor_url', 'https://madtech.my.id');

        // 3.2 Logo & Favicon
        $this->migrator->add('admin_branding.logo_light', '/logo.svg');
        $this->migrator->add('admin_branding.logo_dark', '/logo.svg');
        $this->migrator->add('admin_branding.logo_compact', '/logo-icon.svg');
        $this->migrator->add('admin_branding.admin_favicon', '/favicon.ico');

        // 3.3 Halaman Autentikasi
        $this->migrator->add('admin_branding.auth_heading', 'Selamat Datang Kembali');
        $this->migrator->add('admin_branding.auth_tagline', 'Masuk untuk mengelola sistem dan data perusahaan');
        $this->migrator->add('admin_branding.auth_background_image', null);
        $this->migrator->add('admin_branding.auth_footer_text', 'Dilindungi dengan standar keamanan enterprise & Two-Factor Authentication.');
    }
};

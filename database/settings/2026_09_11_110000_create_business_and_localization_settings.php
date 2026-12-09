<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // 1. Identitas Bisnis (Business Profile)
        $this->migrator->add('business.company_name', 'Tech Journey Mad People');
        $this->migrator->add('business.app_name', 'Admin Panel Tech Journey');
        $this->migrator->add('business.tagline', 'Empowering Digital Innovation');
        $this->migrator->add('business.description', 'Boilerplate Admin Panel Laravel modern, elegan, dan responsif.');
        $this->migrator->add('business.logo_url', '/logo.svg');
        $this->migrator->add('business.favicon_url', '/favicon.ico');
        $this->migrator->add('business.email', 'contact@madtech.my.id');
        $this->migrator->add('business.phone', '+62 812-3456-7890');
        $this->migrator->add('business.address', 'Jakarta, Indonesia');
        $this->migrator->add('business.copyright', 'Tech Journey Mad People');
        $this->migrator->add('business.copyright_url', 'https://madtech.my.id');

        // 2. Regional & Lokalisasi (Localization)
        $this->migrator->add('localization.timezone', 'Asia/Jakarta');
        $this->migrator->add('localization.default_locale', 'id');
        $this->migrator->add('localization.date_format', 'd F Y');
        $this->migrator->add('localization.time_format', 'H:i');
        $this->migrator->add('localization.currency', 'IDR');
        $this->migrator->add('localization.currency_symbol', 'Rp');
        $this->migrator->add('localization.first_day_of_week', 'monday');
    }
};

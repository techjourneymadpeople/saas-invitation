<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Sistem & Pemeliharaan (System & Maintenance)
        $this->migrator->add('system.maintenance_mode', false);
        $this->migrator->add('system.maintenance_message', 'Sistem sedang dalam pemeliharaan rutin. Kami akan segera kembali melayani Anda.');
        $this->migrator->add('system.maintenance_secret', 'madtech-admin-bypass');
        $this->migrator->add('system.allow_registration', false);
        $this->migrator->add('system.max_login_attempts', 5);
        $this->migrator->add('system.session_lifetime', 120);
        $this->migrator->add('system.force_https', false);
        $this->migrator->add('system.enable_activity_log', true);
    }
};

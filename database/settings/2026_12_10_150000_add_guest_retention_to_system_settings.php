<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('system.guest_retention_days', 7);
        $this->migrator->add('system.guest_retention_warning_days', 2);
    }

    public function down(): void
    {
        $this->migrator->delete('system.guest_retention_days');
        $this->migrator->delete('system.guest_retention_warning_days');
    }
};

<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // 1. Legalitas
        $this->migrator->add('business.npwp', null);

        // 2. Google Maps Embed
        $this->migrator->add('business.google_map_embed', null);

        // 3. Rekening Bank
        $this->migrator->add('business.bank_name', null);
        $this->migrator->add('business.bank_account_number', null);
        $this->migrator->add('business.bank_account_holder', null);

        // 4. Media Sosial
        $this->migrator->add('business.social_tiktok', null);
        $this->migrator->add('business.social_youtube', null);
        $this->migrator->add('business.social_facebook', null);
        $this->migrator->add('business.social_instagram', null);
        $this->migrator->add('business.social_twitter', null);
    }
};

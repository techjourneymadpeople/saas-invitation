<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class LocalizationSettings extends Settings
{
    public string $timezone;

    public string $default_locale;

    public string $date_format;

    public string $time_format;

    public string $currency;

    public string $currency_symbol;

    public string $first_day_of_week;

    public static function group(): string
    {
        return 'localization';
    }
}

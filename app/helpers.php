<?php

use App\Settings\AdminBrandingSettings;
use App\Settings\LocalizationSettings;
use App\Settings\SystemSettings;
use App\Settings\WebSettings;
use App\Support\FormatHelper;

if (! function_exists('format_date')) {
    /**
     * Format a date according to system settings.
     */
    function format_date($date, ?string $format = null): string
    {
        return FormatHelper::date($date, $format);
    }
}

if (! function_exists('format_time')) {
    /**
     * Format a time according to system settings.
     */
    function format_time($date, ?string $format = null): string
    {
        return FormatHelper::time($date, $format);
    }
}

if (! function_exists('format_datetime')) {
    /**
     * Format date and time according to system settings.
     */
    function format_datetime($date, string $separator = ', '): string
    {
        return FormatHelper::datetime($date, $separator);
    }
}

if (! function_exists('format_currency')) {
    /**
     * Format currency amount according to system settings.
     */
    function format_currency($amount, bool $withSymbol = true): string
    {
        return FormatHelper::currency($amount, $withSymbol);
    }
}

if (! function_exists('format_number')) {
    /**
     * Format a numeric value according to system number_format setting.
     */
    function format_number($number, int $decimals = 2): string
    {
        return FormatHelper::number($number, $decimals);
    }
}

if (! function_exists('web_setting')) {
    /**
     * Retrieve a website setting instance or property.
     */
    function web_setting(?string $key = null, $default = null)
    {
        try {
            $settings = app(WebSettings::class);
            if ($key === null) {
                return $settings;
            }

            return $settings->{$key} ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (! function_exists('admin_branding_setting')) {
    /**
     * Retrieve an admin branding setting instance or property.
     */
    function admin_branding_setting(?string $key = null, $default = null)
    {
        try {
            $settings = app(AdminBrandingSettings::class);
            if ($key === null) {
                return $settings;
            }

            return $settings->{$key} ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (! function_exists('system_setting')) {
    /**
     * Retrieve a system setting instance or property.
     */
    function system_setting(?string $key = null, $default = null)
    {
        try {
            $settings = app(SystemSettings::class);
            if ($key === null) {
                return $settings;
            }

            return $settings->{$key} ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (! function_exists('localization_setting')) {
    /**
     * Retrieve a localization setting instance or property.
     */
    function localization_setting(?string $key = null, $default = null)
    {
        try {
            // Priority 1: Check unified system settings
            $system = app(SystemSettings::class);
            if ($key !== null && isset($system->{$key})) {
                return $system->{$key};
            }

            // Priority 2: Fallback to LocalizationSettings
            $settings = app(LocalizationSettings::class);
            if ($key === null) {
                return $settings;
            }

            return $settings->{$key} ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

<?php

namespace App\Support;

use App\Settings\LocalizationSettings;
use Carbon\Carbon;

class FormatHelper
{
    /**
     * Format a date according to the system localization settings.
     */
    public static function date($date, ?string $format = null): string
    {
        if (empty($date)) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        if ($format) {
            return $carbon->translatedFormat($format);
        }

        try {
            $system = app(\App\Settings\SystemSettings::class);
            $format = $system->date_format ?? app(LocalizationSettings::class)->date_format ?? 'd F Y';
        } catch (\Throwable $e) {
            $format = 'd F Y';
        }

        return $carbon->translatedFormat($format);
    }

    /**
     * Format a time according to the system localization settings.
     */
    public static function time($date, ?string $format = null): string
    {
        if (empty($date)) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        if ($format) {
            return $carbon->format($format);
        }

        try {
            $system = app(\App\Settings\SystemSettings::class);
            $format = $system->time_format ?? app(LocalizationSettings::class)->time_format ?? 'H:i';
        } catch (\Throwable $e) {
            $format = 'H:i';
        }

        return $carbon->format($format);
    }

    /**
     * Format date and time combined according to the system localization settings.
     */
    public static function datetime($date, string $separator = ', '): string
    {
        if (empty($date)) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return self::date($carbon) . $separator . self::time($carbon);
    }

    /**
     * Format currency amount with symbol.
     */
    public static function currency($amount, bool $withSymbol = true): string
    {
        if (!is_numeric($amount)) {
            return '-';
        }

        try {
            $system = app(\App\Settings\SystemSettings::class);
            $symbol = $system->currency_symbol ?? app(LocalizationSettings::class)->currency_symbol ?? 'Rp';
            $currency = $system->currency_code ?? app(LocalizationSettings::class)->currency ?? 'IDR';
        } catch (\Throwable $e) {
            $symbol = 'Rp';
            $currency = 'IDR';
        }

        $decimals = in_array(strtoupper($currency), ['IDR', 'JPY']) ? 0 : 2;
        $decimalSeparator = in_array(strtoupper($currency), ['IDR']) ? ',' : '.';
        $thousandsSeparator = in_array(strtoupper($currency), ['IDR']) ? '.' : ',';

        $formatted = number_format((float) $amount, $decimals, $decimalSeparator, $thousandsSeparator);

        if ($withSymbol) {
            return $symbol . ' ' . $formatted;
        }

        return $formatted;
    }

    /**
     * Format a number according to the system number_format setting.
     */
    public static function number($number, int $decimals = 2): string
    {
        if (!is_numeric($number)) {
            return '-';
        }

        try {
            $system = app(\App\Settings\SystemSettings::class);
            $format = $system->number_format ?? 'id_ID';
        } catch (\Throwable $e) {
            $format = 'id_ID';
        }

        switch ($format) {
            case 'en_US':
                $decPoint = '.';
                $thousandsSep = ',';
                break;
            case 'de_DE':
                $decPoint = ',';
                $thousandsSep = ' ';
                break;
            case 'id_ID':
            default:
                $decPoint = ',';
                $thousandsSep = '.';
                break;
        }

        return number_format((float) $number, $decimals, $decPoint, $thousandsSep);
    }

    /**
     * Get first day of week as Carbon constant or string.
     */
    public static function firstDayOfWeek(): string
    {
        try {
            $system = app(\App\Settings\SystemSettings::class);
            return $system->first_day_of_week ?? app(LocalizationSettings::class)->first_day_of_week ?? 'monday';
        } catch (\Throwable $e) {
            return 'monday';
        }
    }
}

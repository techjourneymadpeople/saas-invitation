<?php

namespace App\Enums;

enum TenantType: string
{
    case Personal = 'personal';
    case Wo = 'wo';
    case Reseller = 'reseller';
    case Institution = 'institution';

    /**
     * Label tampilan tipe tenant dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Personal',
            self::Wo => 'Wedding / Event Organizer',
            self::Reseller => 'Reseller',
            self::Institution => 'Institusi',
        };
    }
}

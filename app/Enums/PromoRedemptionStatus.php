<?php

namespace App\Enums;

enum PromoRedemptionStatus: string
{
    case Reserved = 'reserved';
    case Used = 'used';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Direservasi',
            self::Used => 'Terpakai',
            self::Released => 'Dikembalikan',
        };
    }
}

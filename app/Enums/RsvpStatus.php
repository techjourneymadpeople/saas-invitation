<?php

namespace App\Enums;

enum RsvpStatus: string
{
    case Attending = 'attending';
    case Declined = 'declined';
    case Maybe = 'maybe';

    public function label(): string
    {
        return match ($this) {
            self::Attending => 'Hadir',
            self::Declined => 'Tidak Hadir',
            self::Maybe => 'Masih Ragu',
        };
    }
}

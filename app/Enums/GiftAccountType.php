<?php

namespace App\Enums;

enum GiftAccountType: string
{
    case Bank = 'bank';
    case Ewallet = 'ewallet';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Rekening Bank',
            self::Ewallet => 'E-Wallet',
            self::Qris => 'QRIS',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}

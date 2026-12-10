<?php

namespace App\Enums;

enum InviteStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Opened = 'opened';

    /**
     * Label tampilan status undangan tamu dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Dikirim',
            self::Sent => 'Terkirim',
            self::Opened => 'Dibuka',
        };
    }

    /**
     * Daftar opsi untuk komponen select.
     *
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

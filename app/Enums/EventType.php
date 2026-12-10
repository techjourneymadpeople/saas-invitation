<?php

namespace App\Enums;

enum EventType: string
{
    case Wedding = 'wedding';
    case Khitan = 'khitan';
    case Pengajian = 'pengajian';
    case Corporate = 'corporate';
    case Birthday = 'birthday';
    case Other = 'other';

    /**
     * Label tampilan jenis acara dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Pernikahan',
            self::Khitan => 'Khitanan',
            self::Pengajian => 'Pengajian / Syukuran',
            self::Corporate => 'Acara Kantor',
            self::Birthday => 'Ulang Tahun',
            self::Other => 'Lainnya',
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

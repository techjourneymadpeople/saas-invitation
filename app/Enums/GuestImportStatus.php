<?php

namespace App\Enums;

enum GuestImportStatus: string
{
    case PendingPreview = 'pending_preview';
    case Queued = 'queued';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Label tampilan status import dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPreview => 'Menunggu Konfirmasi',
            self::Queued => 'Dalam Antrean',
            self::Processing => 'Sedang Diproses',
            self::Completed => 'Selesai',
            self::Failed => 'Gagal',
        };
    }
}

<?php

namespace App\Console\Commands;

use App\Services\EventRetentionService;
use Illuminate\Console\Command;

class ProcessEventRetentionCommand extends Command
{
    protected $signature = 'events:process-retention';

    protected $description = 'Menandai acara kedaluwarsa, mengirim notifikasi retensi, dan menghapus data tamu sesuai masa retensi';

    public function handle(EventRetentionService $retentionService): int
    {
        $result = $retentionService->run();

        $this->info(sprintf(
            'Retensi selesai: %d acara kedaluwarsa, %d notifikasi dikirim, %d acara dibersihkan (%d tamu dihapus).',
            $result['expired_events'],
            $result['warned_events'],
            $result['purged_events'],
            $result['purged_guests'],
        ));

        return self::SUCCESS;
    }
}

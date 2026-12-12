<?php

namespace App\Console\Commands;

use App\Services\TemplatePackSyncService;
use Illuminate\Console\Command;

class SyncTemplatePacksCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'templates:sync {--path= : Direktori custom template packs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan Blade template pack berbasis manifest.json ke galeri template';

    /**
     * Execute the console command.
     */
    public function handle(TemplatePackSyncService $syncService): int
    {
        $result = $syncService->sync($this->option('path') ?: null);

        $this->info(sprintf(
            'Sinkronisasi selesai: %d pack (%d baru, %d diperbarui).',
            $result['synced'],
            $result['created'],
            $result['updated']
        ));

        return self::SUCCESS;
    }
}

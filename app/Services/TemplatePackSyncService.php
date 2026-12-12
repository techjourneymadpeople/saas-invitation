<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class TemplatePackSyncService
{
    public function __construct(
        protected TemplatePackArchiveService $archiveService,
    ) {}

    /**
     * Sinkronkan seluruh template pack HTML/CSS/JS dari direktori sumber ke galeri template.
     *
     * @return array{synced: int, created: int, updated: int, slugs: list<string>}
     */
    public function sync(?string $packsPath = null): array
    {
        $basePath = $packsPath ?? config('templates.packs_path', database_path('seeders/template-packs'));

        if (! File::isDirectory($basePath)) {
            return ['synced' => 0, 'created' => 0, 'updated' => 0, 'slugs' => []];
        }

        $directories = File::directories($basePath);
        $created = 0;
        $updated = 0;
        $slugs = [];

        foreach ($directories as $dir) {
            $manifestPath = $dir.DIRECTORY_SEPARATOR.'manifest.json';
            if (! File::exists($manifestPath)) {
                continue;
            }

            $version = $this->archiveService->importFromDirectory($dir, null, true);
            if ($version->version === 1) {
                $created++;
            } else {
                $updated++;
            }
            $slugs[] = $version->template->slug;
        }

        return [
            'synced' => $created + $updated,
            'created' => $created,
            'updated' => $updated,
            'slugs' => $slugs,
        ];
    }
}

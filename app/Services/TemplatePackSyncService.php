<?php

namespace App\Services;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\TemplateVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class TemplatePackSyncService
{
    /**
     * Sinkronkan seluruh Blade template pack dari direktori packs ke tabel templates & template_versions.
     *
     * @return array{synced: int, created: int, updated: int, slugs: list<string>}
     */
    public function sync(?string $packsPath = null): array
    {
        $basePath = $packsPath ?? config('templates.packs_path', resource_path('views/templates/packs'));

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

            $manifest = json_decode((string) File::get($manifestPath), true);
            if (! is_array($manifest)) {
                throw new RuntimeException("Manifest JSON tidak valid pada {$manifestPath}");
            }

            $this->validateManifest($manifest, $manifestPath);

            $samplePath = $dir.DIRECTORY_SEPARATOR.'sample.json';
            $sampleData = File::exists($samplePath)
                ? (json_decode((string) File::get($samplePath), true) ?: [])
                : [];

            DB::transaction(function () use ($manifest, $sampleData, &$created, &$updated, &$slugs): void {
                $existing = Template::withTrashed()->where('slug', $manifest['slug'])->first();

                if ($existing && $existing->trashed()) {
                    $existing->restore();
                }

                $template = Template::updateOrCreate(
                    ['slug' => $manifest['slug']],
                    [
                        'name' => $manifest['name'],
                        'category' => $manifest['category'] ?? 'wedding',
                        'thumbnail_url' => $manifest['thumbnail'] ?? null,
                        'is_premium' => (bool) ($manifest['is_premium'] ?? false),
                        'status' => TemplateStatus::Published,
                    ]
                );

                if ($existing) {
                    $updated++;
                } else {
                    $created++;
                }

                $versionNumber = max(1, (int) ($manifest['version'] ?? 1));

                $projectData = [
                    'driver' => 'blade',
                    'schema_version' => (string) ($manifest['schema_version'] ?? '1.0'),
                    'view' => $manifest['view'],
                    'supports' => array_values($manifest['supports'] ?? []),
                    'sample' => is_array($sampleData) ? $sampleData : [],
                ];

                $fields = array_values($manifest['fields'] ?? []);

                $version = TemplateVersion::updateOrCreate(
                    [
                        'template_id' => $template->id,
                        'version' => $versionNumber,
                    ],
                    [
                        'project_data' => $projectData,
                        'html' => '',
                        'css' => '',
                        'fields' => $fields,
                        'published_at' => now(),
                    ]
                );

                if ((int) $template->current_version_id !== (int) $version->id) {
                    $template->forceFill(['current_version_id' => $version->id])->save();
                }

                $slugs[] = $template->slug;
            });
        }

        return [
            'synced' => $created + $updated,
            'created' => $created,
            'updated' => $updated,
            'slugs' => $slugs,
        ];
    }

    /**
     * Validasi kontrak minimum manifest.json template pack.
     *
     * @param  array<string, mixed>  $manifest
     */
    protected function validateManifest(array $manifest, string $manifestPath): void
    {
        foreach (['slug', 'name', 'view'] as $requiredKey) {
            if (empty($manifest[$requiredKey]) || ! is_string($manifest[$requiredKey])) {
                throw new RuntimeException("Field '{$requiredKey}' wajib ada di {$manifestPath}");
            }
        }

        if (! view()->exists($manifest['view'])) {
            throw new RuntimeException("View '{$manifest['view']}' tidak ditemukan untuk {$manifestPath}");
        }
    }
}

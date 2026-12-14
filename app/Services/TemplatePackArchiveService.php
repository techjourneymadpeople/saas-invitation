<?php

namespace App\Services;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\TemplateVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class TemplatePackArchiveService
{
    public function __construct(
        protected MediaService $mediaService,
    ) {}

    /**
     * Ekstensi file yang diizinkan di dalam template pack.
     *
     * @var list<string>
     */
    protected const ALLOWED_EXTENSIONS = [
        'html', 'css', 'js', 'json',
        'webp', 'png', 'jpg', 'jpeg', 'gif', 'svg',
        'woff', 'woff2', 'ttf', 'mp3', 'ogg', 'wav',
    ];

    /**
     * Token sistem yang boleh dipakai di HTML tanpa harus dideklarasikan di manifest.fields.
     *
     * @var list<string>
     */
    protected const SYSTEM_TOKENS = [
        'guest.name',
    ];

    /**
     * Unggah dan validasi arsip ZIP template pack dari admin.
     */
    public function importFromZip(UploadedFile $zipFile, ?int $actorId = null, bool $publishImmediately = false): TemplateVersion
    {
        $maxBytes = (int) config('templates.max_zip_kb', 15360) * 1024;
        if ($zipFile->getSize() > $maxBytes) {
            throw ValidationException::withMessages([
                'pack_zip' => ['Ukuran file ZIP melebihi batas maksimal.'],
            ]);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile->getRealPath()) !== true) {
            throw ValidationException::withMessages([
                'pack_zip' => ['File ZIP tidak valid atau rusak.'],
            ]);
        }

        try {
            $files = $this->extractAndValidateZipEntries($zip);
        } finally {
            $zip->close();
        }

        return $this->persistValidatedFiles($files, $actorId, $publishImmediately);
    }

    /**
     * Pasang template pack dari direktori lokal (untuk seeder/sync 3 pack contoh)
     * menggunakan pipeline validasi yang sama.
     */
    public function importFromDirectory(string $directory, ?int $actorId = null, bool $publishImmediately = true): TemplateVersion
    {
        if (! File::isDirectory($directory)) {
            throw ValidationException::withMessages([
                'pack_zip' => ["Direktori pack tidak ditemukan: {$directory}"],
            ]);
        }

        $files = [];
        foreach (File::allFiles($directory) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            $this->assertSafeRelativePath($relative);
            $this->assertAllowedExtension($relative);
            $files[$relative] = $file->getContents();
        }

        return $this->persistValidatedFiles($files, $actorId, $publishImmediately);
    }

    /**
     * @return array<string, string>
     */
    protected function extractAndValidateZipEntries(ZipArchive $zip): array
    {
        $maxEntries = (int) config('templates.max_entries', 250);
        $maxExtracted = (int) config('templates.max_extracted_bytes', 31457280);

        if ($zip->numFiles < 1 || $zip->numFiles > $maxEntries) {
            throw ValidationException::withMessages([
                'pack_zip' => ["Jumlah file di dalam ZIP harus antara 1 sampai {$maxEntries}."],
            ]);
        }

        $rawEntries = [];
        $totalSize = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $stat = $zip->statIndex($i);

            // Tolak symlink Unix (mode 0120000)
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX) {
                $fileType = ($attr >> 16) & 0170000;
                if ($fileType === 0120000) {
                    throw ValidationException::withMessages([
                        'pack_zip' => ["Symlink tidak diizinkan di dalam ZIP ({$name})."],
                    ]);
                }
            }

            // Abaikan entri direktori & metadata macOS
            if (str_ends_with($name, '/') || str_starts_with($name, '__MACOSX/')) {
                continue;
            }

            $this->assertSafeRelativePath($name);

            $size = (int) ($stat['size'] ?? 0);
            $totalSize += $size;
            if ($totalSize > $maxExtracted) {
                throw ValidationException::withMessages([
                    'pack_zip' => ['Total ukuran isi ZIP melebihi batas maksimal ekstrak.'],
                ]);
            }

            $content = $zip->getFromIndex($i);
            if ($content === false) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Gagal membaca entri ZIP: {$name}."],
                ]);
            }

            $rawEntries[$name] = $content;
        }

        // Normalisasi jika ZIP dibungkus satu folder root (mis. classic-gold/manifest.json)
        $normalized = $this->stripSingleRootFolder($rawEntries);

        foreach (array_keys($normalized) as $path) {
            $this->assertAllowedExtension($path);
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $entries
     * @return array<string, string>
     */
    protected function stripSingleRootFolder(array $entries): array
    {
        if (isset($entries['manifest.json'])) {
            return $entries;
        }

        $firstSegments = [];
        foreach (array_keys($entries) as $path) {
            $parts = explode('/', $path, 2);
            if (count($parts) < 2) {
                return $entries;
            }
            $firstSegments[$parts[0]] = true;
        }

        if (count($firstSegments) !== 1) {
            return $entries;
        }

        $prefix = array_key_first($firstSegments).'/';
        $stripped = [];
        foreach ($entries as $path => $content) {
            $stripped[substr($path, strlen($prefix))] = $content;
        }

        return $stripped;
    }

    protected function assertSafeRelativePath(string $path): void
    {
        if (
            $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path)
        ) {
            throw ValidationException::withMessages([
                'pack_zip' => ["Path tidak aman (path traversal ditolak): {$path}"],
            ]);
        }
    }

    protected function assertAllowedExtension(string $path): void
    {
        $lower = strtolower($path);
        if (str_ends_with($lower, '.blade.php')) {
            throw ValidationException::withMessages([
                'pack_zip' => ["File Blade tidak diizinkan dalam template pack: {$path}"],
            ]);
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'pack_zip' => ["Ekstensi file tidak diizinkan: {$path}"],
            ]);
        }

        $allowedPrefixes = ['manifest.json', 'index.html', 'sample.json', 'css/', 'js/', 'assets/'];
        $matchesPrefix = false;
        foreach ($allowedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix)) {
                $matchesPrefix = true;
                break;
            }
        }

        if (! $matchesPrefix) {
            throw ValidationException::withMessages([
                'pack_zip' => ["Struktur file tidak sesuai standar pack (hanya manifest.json, index.html, sample.json, css/, js/, assets/): {$path}"],
            ]);
        }
    }

    /**
     * @param  array<string, string>  $files
     */
    protected function persistValidatedFiles(array $files, ?int $actorId, bool $publishImmediately): TemplateVersion
    {
        if (! isset($files['manifest.json']) || ! isset($files['index.html'])) {
            throw ValidationException::withMessages([
                'pack_zip' => ['Template pack wajib memiliki manifest.json dan index.html di root pack.'],
            ]);
        }

        foreach ($files as $path => $content) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'svg') {
                $sanitizedSvg = $this->mediaService->sanitizeSvg($content);
                if (trim($sanitizedSvg) === '' || ! str_contains(strtolower($sanitizedSvg), '<svg')) {
                    throw ValidationException::withMessages([
                        'pack_zip' => ["File SVG tidak valid atau gagal disanitasi ({$path})."],
                    ]);
                }

                $dom = new \DOMDocument('1.0', 'UTF-8');
                $prev = libxml_use_internal_errors(true);
                $validXml = $dom->loadXML($sanitizedSvg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                libxml_clear_errors();
                libxml_use_internal_errors($prev);

                if (! $validXml || ! $dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
                    throw ValidationException::withMessages([
                        'pack_zip' => ["File SVG tidak valid atau gagal disanitasi ({$path})."],
                    ]);
                }

                $files[$path] = $sanitizedSvg;
            } elseif (in_array($ext, ['html', 'css', 'js', 'json'], true)) {
                $this->assertNoPhpOrBladeSyntax($path, $content);
            }
        }

        $manifest = json_decode($files['manifest.json'], true);
        if (! is_array($manifest)) {
            throw ValidationException::withMessages([
                'pack_zip' => ['manifest.json tidak valid (bukan JSON).'],
            ]);
        }

        $this->validateManifestSchema($manifest);
        $this->validateHtmlManifestKeyParity($files['index.html'], $manifest['fields']);

        $sampleData = [];
        if (isset($files['sample.json'])) {
            $decodedSample = json_decode($files['sample.json'], true);
            if (! is_array($decodedSample)) {
                throw ValidationException::withMessages([
                    'pack_zip' => ['sample.json tidak valid (bukan JSON).'],
                ]);
            }
            $sampleData = $decodedSample;
        }

        $slug = (string) $manifest['slug'];

        return DB::transaction(function () use ($manifest, $files, $sampleData, $slug, $actorId, $publishImmediately): TemplateVersion {
            $existing = Template::withTrashed()->where('slug', $slug)->first();
            if ($existing && $existing->trashed()) {
                $existing->restore();
            }

            $nextVersion = $existing
                ? ((int) $existing->versions()->max('version') + 1)
                : max(1, (int) ($manifest['version'] ?? 1));

            $packRelativeDir = trim((string) config('templates.storage_dir', 'template-packs'), '/')."/{$slug}/v{$nextVersion}";
            $publicDisk = Storage::disk('public');

            $cssFiles = [];
            $jsFiles = [];

            // Ekstrak seluruh isi pack ke storage/app/template-packs/{slug}/v{n}/
            // dan publikasikan css/, js/, assets/ ke disk public (/storage/template-packs/{slug}/v{n}/...)
            foreach ($files as $relativePath => $content) {
                $privatePath = storage_path('app/'.str_replace('/', DIRECTORY_SEPARATOR, "{$packRelativeDir}/{$relativePath}"));
                File::ensureDirectoryExists(dirname($privatePath));
                File::put($privatePath, $content);

                if (
                    str_starts_with($relativePath, 'css/')
                    || str_starts_with($relativePath, 'js/')
                    || str_starts_with($relativePath, 'assets/')
                ) {
                    $publicDisk->put("{$packRelativeDir}/{$relativePath}", $content);

                    if (str_starts_with($relativePath, 'css/') && str_ends_with(strtolower($relativePath), '.css')) {
                        $cssFiles[] = $relativePath;
                    }
                    if (str_starts_with($relativePath, 'js/') && str_ends_with(strtolower($relativePath), '.js')) {
                        $jsFiles[] = $relativePath;
                    }
                }
            }

            sort($cssFiles);
            sort($jsFiles);

            $publicPrefix = '/storage/'.$packRelativeDir;

            $thumbnail = $manifest['thumbnail'] ?? null;
            if (is_string($thumbnail) && str_starts_with($thumbnail, 'assets/')) {
                $thumbnail = $publicPrefix.'/'.$thumbnail;
            }

            if (! $existing) {
                $template = Template::create([
                    'name' => $manifest['name'],
                    'slug' => $slug,
                    'category' => $manifest['category'] ?? 'wedding',
                    'design_style' => $manifest['design_style'] ?? null,
                    'thumbnail_url' => $thumbnail,
                    'is_premium' => (bool) ($manifest['is_premium'] ?? false),
                    'status' => $publishImmediately ? TemplateStatus::Published : TemplateStatus::Draft,
                    'created_by' => $actorId,
                ]);
            } else {
                $template = $existing;
                $template->fill([
                    'name' => $manifest['name'],
                    'category' => $manifest['category'] ?? $template->category,
                    'design_style' => $manifest['design_style'] ?? $template->design_style,
                    'thumbnail_url' => $thumbnail ?: $template->thumbnail_url,
                    'is_premium' => (bool) ($manifest['is_premium'] ?? false),
                ])->save();
            }

            $version = $template->versions()->create([
                'version' => $nextVersion,
                'project_data' => [
                    'driver' => 'html_pack',
                    'schema_version' => (string) ($manifest['schema_version'] ?? '1.0'),
                    'pack_dir' => $packRelativeDir,
                    'public_prefix' => $publicPrefix,
                    'css_files' => $cssFiles,
                    'js_files' => $jsFiles,
                    'supports' => array_values($manifest['supports'] ?? []),
                    'sample' => $sampleData,
                ],
                'html' => $files['index.html'],
                'css' => '',
                'fields' => array_values($manifest['fields']),
                'published_at' => $publishImmediately ? now() : null,
            ]);

            if ($publishImmediately || ! $template->current_version_id) {
                $template->forceFill([
                    'current_version_id' => $version->id,
                    'status' => $publishImmediately ? TemplateStatus::Published : $template->status,
                ])->save();
            }

            return $version;
        });
    }

    protected function assertNoPhpOrBladeSyntax(string $path, string $content): void
    {
        $forbiddenPatterns = [
            '/<\?php/i',
            '/<\?=/',
            '/<\?(?!xml)/i',
            '/@php\b/i',
            '/@endphp\b/i',
            '/@if\s*\(/i',
            '/@foreach\s*\(/i',
            '/@forelse\s*\(/i',
            '/@for\s*\(/i',
            '/@while\s*\(/i',
            '/@include\s*\(/i',
            '/@extends\s*\(/i',
            '/@section\s*\(/i',
            '/@yield\s*\(/i',
            '/@push\s*\(/i',
            '/@stack\s*\(/i',
            '/\{!!/',
            '/\{\{--/',
        ];

        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Sintaks PHP atau Blade dilarang di dalam template pack ({$path})."],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    protected function validateManifestSchema(array $manifest): void
    {
        if (empty($manifest['slug']) || ! is_string($manifest['slug']) || ! preg_match('/^[a-z0-9\-]+$/', $manifest['slug'])) {
            throw ValidationException::withMessages([
                'pack_zip' => ['manifest.json wajib memiliki slug valid (huruf kecil, angka, tanda -).'],
            ]);
        }

        if (empty($manifest['name']) || ! is_string($manifest['name'])) {
            throw ValidationException::withMessages([
                'pack_zip' => ['manifest.json wajib memiliki field name.'],
            ]);
        }

        if (! empty($manifest['category'])) {
            $validCategories = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
            if ($validCategories !== [] && ! array_key_exists((string) $manifest['category'], $validCategories)) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Kategori '{$manifest['category']}' di manifest.json tidak terdaftar pada Kategori Utama aktif."],
                ]);
            }
        }

        if (! empty($manifest['design_style'])) {
            $validStyles = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);
            if ($validStyles !== [] && ! array_key_exists((string) $manifest['design_style'], $validStyles)) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Gaya desain '{$manifest['design_style']}' di manifest.json tidak terdaftar pada Gaya Desain aktif."],
                ]);
            }
        }

        if (! isset($manifest['fields']) || ! is_array($manifest['fields'])) {
            throw ValidationException::withMessages([
                'pack_zip' => ['manifest.json wajib memiliki array fields.'],
            ]);
        }

        $allowedTypes = ['text', 'textarea', 'image', 'datetime', 'url', 'number', 'color'];
        foreach ($manifest['fields'] as $index => $field) {
            if (
                ! is_array($field)
                || empty($field['key']) || ! is_string($field['key'])
                || ! preg_match('/^[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+)*$/', $field['key'])
                || empty($field['label']) || ! is_string($field['label'])
            ) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Field manifest pada indeks {$index} tidak valid (key & label wajib)."],
                ]);
            }

            $type = $field['type'] ?? 'text';
            if (! in_array($type, $allowedTypes, true)) {
                throw ValidationException::withMessages([
                    'pack_zip' => ["Tipe field '{$type}' pada key '{$field['key']}' tidak didukung."],
                ]);
            }
        }
    }

    /**
     * Pastikan setiap {{key}} di HTML terdaftar di manifest.fields dan sebaliknya.
     *
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function validateHtmlManifestKeyParity(string $html, array $fields): void
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', $html, $matches);
        $htmlKeys = array_values(array_unique($matches[1] ?? []));

        $manifestKeys = array_values(array_unique(array_map(
            fn (array $field) => (string) $field['key'],
            $fields
        )));

        $htmlComparable = array_values(array_diff($htmlKeys, self::SYSTEM_TOKENS));

        $missingInManifest = array_values(array_diff($htmlComparable, $manifestKeys));
        if ($missingInManifest !== []) {
            throw ValidationException::withMessages([
                'pack_zip' => ['Placeholder HTML berikut belum terdaftar di manifest.fields: '.implode(', ', $missingInManifest)],
            ]);
        }

        $unusedInHtml = array_values(array_diff($manifestKeys, $htmlKeys));
        if ($unusedInHtml !== []) {
            throw ValidationException::withMessages([
                'pack_zip' => ['Key di manifest.fields berikut tidak dipakai di index.html: '.implode(', ', $unusedInHtml)],
            ]);
        }
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Str;

class TemplateTokenService
{
    /**
     * Label bawaan dalam bahasa Indonesia untuk token yang umum dipakai.
     *
     * @var array<string, string>
     */
    public const COMMON_LABELS = [
        'couple.names' => 'Nama Mempelai',
        'couple.bride' => 'Nama Mempelai Wanita',
        'couple.groom' => 'Nama Mempelai Pria',
        'couple.photo' => 'Foto Mempelai',
        'event.title' => 'Judul Acara',
        'event.starts_at' => 'Waktu Mulai Acara',
        'event.location' => 'Lokasi Acara',
        'event.map_url' => 'Tautan Peta',
        'guest.name' => 'Nama Tamu',
        'invitation.greeting' => 'Kata Sambutan',
        'invitation.story' => 'Kisah / Cerita',
        'invitation.quote' => 'Kutipan / Doa',
    ];

    /**
     * Ekstrak seluruh token {{path.ke.data}} dari teks dan atribut HTML menjadi daftar fields terstruktur.
     *
     * @param  array<string, mixed>|null  $projectData
     * @return list<array{key: string, label: string, type: string, required: bool, default: string}>
     */
    public function extractFields(?string $html, ?array $projectData = null): array
    {
        $sources = [];
        if ($html !== null && trim($html) !== '') {
            $sources[] = $html;
        }
        if (! empty($projectData)) {
            $encoded = json_encode($projectData, JSON_UNESCAPED_UNICODE);
            if ($encoded !== false) {
                $sources[] = $encoded;
            }
        }

        if (empty($sources)) {
            return [];
        }

        $fields = [];
        $seen = [];

        foreach ($sources as $source) {
            if (! preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $source, $matches)) {
                continue;
            }

            foreach ($matches[1] as $rawKey) {
                $key = trim($rawKey);
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $fields[] = [
                    'key' => $key,
                    'label' => $this->resolveLabel($key),
                    'type' => $this->inferType($key, $html ?? ''),
                    'required' => $this->isRequiredByDefault($key),
                    'default' => '',
                ];
            }
        }

        return $fields;
    }

    /**
     * Ganti token {{path.ke.data}} pada teks dan atribut HTML dengan nilai dari array data (ter-escape HTML).
     *
     * @param  array<string, mixed>  $data
     */
    public function replaceTokens(?string $html, array $data): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
            function (array $matches) use ($data): string {
                $key = trim($matches[1]);
                $value = data_get($data, $key);

                if ($value === null || is_array($value) || is_object($value)) {
                    return '';
                }

                return e((string) $value);
            },
            $html
        );
    }

    protected function resolveLabel(string $key): string
    {
        if (isset(self::COMMON_LABELS[$key])) {
            return self::COMMON_LABELS[$key];
        }

        return Str::title(str_replace(['.', '_', '-'], ' ', $key));
    }

    protected function inferType(string $key, string $html): string
    {
        $lower = strtolower($key);

        if (
            preg_match('/\.(photo|image|avatar|cover|banner|logo|thumbnail)$/', $lower)
            || preg_match('/<img[^>]+src\s*=\s*["\'][^"\']*\{\{\s*'.preg_quote($key, '/').'\s*\}\}/i', $html)
        ) {
            return 'image';
        }

        if (preg_match('/\.(starts_at|ends_at|date|datetime)$/', $lower)) {
            return 'datetime';
        }

        if (preg_match('/\.(url|link|map_url|livestream_url)$/', $lower)) {
            return 'url';
        }

        if (preg_match('/\.(story|greeting|quote|address|description|note|bio)$/', $lower)) {
            return 'textarea';
        }

        return 'text';
    }

    protected function isRequiredByDefault(string $key): bool
    {
        $lower = strtolower($key);

        // Token opsional atau diisi runtime oleh tamu
        if (str_starts_with($lower, 'guest.') || preg_match('/\.(quote|note|story)$/', $lower)) {
            return false;
        }

        return true;
    }
}

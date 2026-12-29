<?php

namespace App\Services;

use App\Exceptions\AiProviderException;
use App\Models\AiProvider;
use App\Models\TemplateCategory;
use App\Models\TemplateVersion;

class AiTemplateService
{
    public const AVAILABLE_BLOCKS = [
        'countdown' => 'Hitung Mundur (Countdown)',
        'sessions' => 'Daftar Sesi Acara',
        'gallery' => 'Galeri Foto Pre-Wedding',
        'map' => 'Peta Lokasi',
        'rsvp' => 'Form RSVP',
        'wishes' => 'Ucapan & Doa (Buku Tamu)',
        'gift' => 'Amplop Digital / Rekening / QRIS',
        'qr_ticket' => 'Tiket QR Tamu',
        'music' => 'Musik Latar',
    ];

    public function __construct(
        protected AiGatewayService $gateway,
        protected HtmlSanitizer $sanitizer,
        protected TokenService $tokenService,
    ) {}

    /**
     * Generate Master Template baru (HTML, CSS, Fields, Sample) melalui provider AI aktif.
     *
     * @param  array<string, mixed>  $spec
     * @return array{html: string, css: string, fields: list<array<string, mixed>>, sample: array<string, mixed>, assistant_message: string, provider: AiProvider}
     */
    public function generateMasterTemplate(array $spec, ?int $providerId = null): array
    {
        $categorySlug = (string) ($spec['category'] ?? 'wedding');
        $styleSlug = (string) ($spec['design_style'] ?? 'minimalist');
        $categoryLabel = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT)[$categorySlug] ?? $categorySlug;
        $styleLabel = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE)[$styleSlug] ?? $styleSlug;

        $supports = array_values(array_intersect(
            array_keys(self::AVAILABLE_BLOCKS),
            array_map('strval', (array) ($spec['supports'] ?? array_keys(self::AVAILABLE_BLOCKS)))
        ));

        $palette = trim((string) ($spec['palette'] ?? 'Hangat, bersih, dan elegan'));
        $fontPairing = trim((string) ($spec['font_pairing'] ?? 'Playfair Display untuk judul & Plus Jakarta Sans untuk isi'));
        $userBrief = trim((string) ($spec['prompt'] ?? ''));

        $blockInstructions = collect($supports)
            ->map(fn (string $b) => $b === 'countdown'
                ? '<div data-block="countdown" data-target="{{event.starts_at}}"></div>'
                : "<div data-block=\"{$b}\"></div>")
            ->implode("\n");

        $systemPrompt = $this->masterSystemPrompt();

        $userPrompt = implode("\n", array_filter([
            'Buatkan Master Template undangan digital dalam format JSON.',
            'Nama Template: '.($spec['name'] ?? 'Template Undangan'),
            "Kategori Acara: {$categorySlug} ({$categoryLabel})",
            "Gaya Desain: {$styleSlug} ({$styleLabel})",
            "Palet Warna: {$palette}",
            "Tipografi: {$fontPairing}",
            $userBrief !== '' ? "Instruksi Tambahan Admin: {$userBrief}" : null,
            "Blok Dinamis Wajib Disertakan (biarkan tag kosong):\n{$blockInstructions}",
            'Pastikan desain responsif dari lebar 360px (HP) hingga desktop, bersih, dan siap diisi ulang dengan data pelanggan.',
        ]));

        $result = $this->gateway->generateJson($systemPrompt, $userPrompt, [], $providerId);

        return $this->normalizeAiPayload($result['data'], $result['provider'], $supports);
    }

    /**
     * Revisi Master Template yang sudah ada berdasarkan instruksi chat Admin/Editor.
     *
     * @return array{html: string, css: string, fields: list<array<string, mixed>>, sample: array<string, mixed>, assistant_message: string, provider: AiProvider}
     */
    public function reviseMasterTemplate(
        TemplateVersion $version,
        string $instruction,
        ?int $providerId = null,
    ): array {
        $projectData = is_array($version->project_data) ? $version->project_data : [];
        $supports = array_values((array) ($projectData['supports'] ?? array_keys(self::AVAILABLE_BLOCKS)));
        $history = array_slice((array) ($projectData['chat_history'] ?? []), -6);

        $currentState = [
            'html' => (string) ($version->html ?? ''),
            'css' => (string) ($version->css ?? ''),
            'fields' => $version->fields ?? [],
            'sample' => $projectData['sample'] ?? [],
        ];

        $userPrompt = implode("\n\n", [
            'Berikut desain Master Template saat ini (JSON):',
            json_encode($currentState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            "Instruksi revisi dari Admin/Editor:\n{$instruction}",
            'Kembalikan JSON lengkap yang sudah diperbarui (html, css, fields, sample, assistant_message). Jangan hapus penanda <div data-block="..."></div> yang sudah ada.',
        ]);

        $result = $this->gateway->generateJson($this->masterSystemPrompt(), $userPrompt, $history, $providerId);

        return $this->normalizeAiPayload($result['data'], $result['provider'], $supports);
    }

    protected function masterSystemPrompt(): string
    {
        return <<<'PROMPT'
Anda adalah desainer UI & pengembang frontend HTML/CSS ahli untuk platform undangan digital SaaS Indonesia.
Anda WAJIB menjawab HANYA dalam satu objek JSON valid dengan key persis:
{
  "html": "...",
  "css": "...",
  "fields": [
    { "key": "couple.names", "label": "Nama Mempelai", "type": "text", "required": true, "default": "Rina & Budi" }
  ],
  "sample": {
    "couple": { "names": "Rina & Budi" }
  },
  "assistant_message": "Penjelasan singkat perubahan/desain yang dibuat dalam bahasa Indonesia"
}

Aturan Wajib:
1. HTML hanya berisi markup isi undangan (dibungkus 1 <div class="tpl-wrapper">...</div>), TANPA <!DOCTYPE>, <html>, <head>, <body>, <script>, <style>, atau atribut event inline (onclick, onload, dll).
2. CSS ditulis terpisah di key "css" (tanpa @import dan tanpa expression()), responsif penuh dari 360px (mobile-first) sampai desktop.
3. Gunakan token {{key.path}} untuk teks/gambar/tanggal yang bisa diubah pelanggan (mis. {{couple.names}}, {{event.title}}, {{event.starts_at}}, {{event.location}}, {{invitation.greeting}}), serta {{guest.name}} untuk sapaan nama tamu.
4. Tipe field yang diizinkan di "fields": text, textarea, image, datetime, url, number, color.
5. Untuk foto placeholder di "sample" dan "fields.default", gunakan URL HTTPS Unsplash yang valid.
6. Blok dinamis platform WAJIB menggunakan tag kosong <div data-block="nama_blok"></div> sesuai daftar blok yang diminta.
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  list<string>  $supports
     * @return array{html: string, css: string, fields: list<array<string, mixed>>, sample: array<string, mixed>, assistant_message: string, provider: AiProvider}
     */
    protected function normalizeAiPayload(array $raw, AiProvider $provider, array $supports): array
    {
        $rawHtml = (string) ($raw['html'] ?? '');
        if (trim($rawHtml) === '') {
            throw new AiProviderException('AI tidak menghasilkan HTML template.');
        }

        $cleanHtml = $this->sanitizer->sanitizeHtml($rawHtml);
        $cleanCss = $this->sanitizer->sanitizeCss((string) ($raw['css'] ?? ''));

        // Pastikan blok dinamis yang diminta tetap ada jika AI lupa menyertakan
        foreach ($supports as $block) {
            if (! preg_match('/data-block=["\']'.preg_quote($block, '/').'["\']/', $cleanHtml)) {
                $marker = $block === 'countdown'
                    ? '<div data-block="countdown" data-target="{{event.starts_at}}"></div>'
                    : "<div data-block=\"{$block}\"></div>";
                $cleanHtml .= "\n".$marker;
            }
        }

        $normalizedFields = $this->normalizeFields((array) ($raw['fields'] ?? []), $cleanHtml);
        $sample = $this->normalizeSample((array) ($raw['sample'] ?? []), $normalizedFields);

        return [
            'html' => $cleanHtml,
            'css' => $cleanCss,
            'fields' => $normalizedFields,
            'sample' => $sample,
            'assistant_message' => trim((string) ($raw['assistant_message'] ?? 'Desain template berhasil dibuat oleh AI.')),
            'provider' => $provider,
        ];
    }

    /**
     * Sinkronkan daftar fields dengan seluruh token {{key.path}} di HTML.
     *
     * @param  array<int, mixed>  $rawFields
     * @return list<array<string, mixed>>
     */
    protected function normalizeFields(array $rawFields, string $html): array
    {
        $allowedTypes = ['text', 'textarea', 'image', 'datetime', 'url', 'number', 'color'];
        $byKey = [];

        foreach ($rawFields as $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '' || str_starts_with($key, 'guest.')) {
                continue;
            }

            $type = (string) ($item['type'] ?? 'text');
            if (! in_array($type, $allowedTypes, true)) {
                $type = 'text';
            }

            $byKey[$key] = [
                'key' => $key,
                'label' => trim((string) ($item['label'] ?? $key)) ?: $key,
                'type' => $type,
                'required' => (bool) ($item['required'] ?? false),
                'default' => (string) ($item['default'] ?? ''),
            ];
        }

        // Tambahkan token HTML yang belum terdaftar di fields secara otomatis
        foreach ($this->tokenService->extractTokens($html) as $token) {
            if (str_starts_with($token, 'guest.') || isset($byKey[$token])) {
                continue;
            }

            $byKey[$token] = [
                'key' => $token,
                'label' => ucwords(str_replace(['.', '_'], ' ', $token)),
                'type' => str_contains($token, 'photo') || str_contains($token, 'image') ? 'image' : 'text',
                'required' => false,
                'default' => '',
            ];
        }

        return array_values($byKey);
    }

    /**
     * @param  array<string, mixed>  $rawSample
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    protected function normalizeSample(array $rawSample, array $fields): array
    {
        $sample = $rawSample;

        foreach ($fields as $field) {
            $key = $field['key'];
            if (data_get($sample, $key) === null && ($field['default'] ?? '') !== '') {
                data_set($sample, $key, $field['default']);
            }
        }

        if (data_get($sample, 'guest.name') === null) {
            data_set($sample, 'guest.name', 'Budi & Keluarga (Demo)');
        }

        return $sample;
    }
}

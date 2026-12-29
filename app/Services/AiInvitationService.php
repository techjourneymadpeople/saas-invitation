<?php

namespace App\Services;

use App\Exceptions\AiProviderException;
use App\Models\Invitation;
use Illuminate\Support\Facades\DB;

class AiInvitationService
{
    public function __construct(
        protected AiGatewayService $gateway,
        protected HtmlSanitizer $sanitizer,
        protected TokenService $tokenService,
    ) {}

    /**
     * Generate desain undangan khusus milik user dari Master Template + data acara + preferensi font/warna.
     *
     * @param  array{font?: string, color_palette?: string, notes?: string}  $preferences
     * @return array{html: string, css: string, assistant_message: string}
     */
    public function generateFromTemplate(Invitation $invitation, array $preferences, ?int $providerId = null): array
    {
        $invitation->loadMissing(['event.sessions', 'templateVersion']);
        $version = $invitation->templateVersion;

        if (! $version) {
            throw new AiProviderException('Pilih Master Template terlebih dahulu sebelum melakukan generate AI.');
        }

        $event = $invitation->event;
        $projectData = is_array($version->project_data) ? $version->project_data : [];
        $supports = array_values((array) ($projectData['supports'] ?? []));

        $userData = array_replace_recursive($invitation->content ?? [], [
            'event' => array_merge($invitation->content['event'] ?? [], [
                'title' => $invitation->content['event']['title'] ?? ($event?->name ?? $invitation->title),
                'starts_at' => $invitation->content['event']['starts_at'] ?? ($event?->starts_at?->toIso8601String() ?? ''),
            ]),
            'guest' => [
                'name' => '{{guest.name}}',
            ],
        ]);

        $fontPref = trim((string) ($preferences['font'] ?? ''));
        $colorPref = trim((string) ($preferences['color_palette'] ?? ''));
        $notesPref = trim((string) ($preferences['notes'] ?? ''));

        $masterPayload = [
            'html' => (string) ($version->html ?? ''),
            'css' => (string) ($version->css ?? ''),
            'blueprint' => $version->blueprint(),
        ];

        $userPrompt = implode("\n\n", array_filter([
            'Master Template Referensi (JSON):',
            json_encode($masterPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Data Acara & Undangan Pemilik (JSON):',
            json_encode($userData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            implode("\n", array_filter([
                'Preferensi Kustomisasi Pemilik:',
                $fontPref !== '' ? "- Font / Tipografi: {$fontPref}" : null,
                $colorPref !== '' ? "- Palet Warna: {$colorPref}" : null,
                $notesPref !== '' ? "- Catatan Tambahan: {$notesPref}" : null,
            ])),
            'Hasilkan HTML & CSS undangan akhir yang sudah terisi data pemilik di atas, menerapkan font & warna yang diminta, serta tetap mempertahankan seluruh <div data-block="..."></div> dan token {{guest.name}}.',
        ]));

        $result = $this->gateway->generateJson($this->userSystemPrompt(), $userPrompt, [], $providerId);

        return $this->persistGeneratedDesign(
            $invitation,
            $result['data'],
            $supports,
            $preferences,
            'Generate awal dari template dengan preferensi font/warna.'
        );
    }

    /**
     * Revisi desain undangan milik user melalui chat (tanpa mengubah Master Template Admin).
     *
     * @return array{html: string, css: string, assistant_message: string}
     */
    public function reviseByChat(Invitation $invitation, string $instruction, ?int $providerId = null): array
    {
        $invitation->loadMissing(['templateVersion']);
        $version = $invitation->templateVersion;
        $projectData = is_array($version?->project_data) ? $version->project_data : [];
        $supports = array_values((array) ($projectData['supports'] ?? []));

        $currentHtml = trim((string) $invitation->custom_html) !== ''
            ? (string) $invitation->custom_html
            : (string) ($version?->html ?? '<div class="tpl-wrapper"><h1>{{event.title}}</h1><p>{{guest.name}}</p></div>');

        $currentCss = trim((string) $invitation->custom_css) !== ''
            ? (string) $invitation->custom_css
            : (string) ($version?->css ?? '');

        $history = array_slice((array) ($invitation->ai_chat_history ?? []), -6);

        $userPrompt = implode("\n\n", [
            'Desain Undangan Saat Ini (JSON):',
            json_encode(['html' => $currentHtml, 'css' => $currentCss], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            "Permintaan Perubahan dari Pemilik Undangan:\n{$instruction}",
            'Kembalikan JSON { "html": "...", "css": "...", "assistant_message": "..." } dengan perubahan yang diminta. Pertahankan seluruh <div data-block="..."></div> dan token {{guest.name}}.',
        ]);

        $result = $this->gateway->generateJson($this->userSystemPrompt(), $userPrompt, $history, $providerId);

        return $this->persistGeneratedDesign(
            $invitation,
            $result['data'],
            $supports,
            null,
            $instruction
        );
    }

    protected function userSystemPrompt(): string
    {
        return <<<'PROMPT'
Anda adalah asisten desainer undangan digital untuk pelanggan SaaS.
Jawab HANYA dalam satu objek JSON valid dengan format persis:
{
  "html": "...",
  "css": "...",
  "assistant_message": "Penjelasan singkat dalam bahasa Indonesia mengenai hasil/perubahan"
}

Aturan Keamanan & Struktur Wajib:
1. Dilarang menulis <!DOCTYPE>, <html>, <head>, <body>, <script>, <style>, iframe, @import, expression(), atau event inline (onclick, onload, dll).
2. Desain harus responsif mobile-first (360px hingga desktop).
3. WAJIB pertahankan seluruh tag blok dinamis <div data-block="..."></div> dalam keadaan kosong.
4. WAJIB pertahankan token {{guest.name}} untuk sapaan nama tamu personal.
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  list<string>  $supports
     * @param  array<string, mixed>|null  $preferences
     * @return array{html: string, css: string, assistant_message: string}
     */
    protected function persistGeneratedDesign(
        Invitation $invitation,
        array $raw,
        array $supports,
        ?array $preferences,
        string $userMessage,
    ): array {
        $rawHtml = (string) ($raw['html'] ?? '');
        if (trim($rawHtml) === '') {
            throw new AiProviderException('AI tidak menghasilkan HTML undangan.');
        }

        $cleanHtml = $this->sanitizer->sanitizeHtml($rawHtml);
        $cleanCss = $this->sanitizer->sanitizeCss((string) ($raw['css'] ?? ''));

        // Pastikan blok dinamis & {{guest.name}} tidak hilang setelah revisi AI
        foreach ($supports as $block) {
            if (! preg_match('/data-block=["\']'.preg_quote($block, '/').'["\']/', $cleanHtml)) {
                $marker = $block === 'countdown'
                    ? '<div data-block="countdown" data-target="{{event.starts_at}}"></div>'
                    : "<div data-block=\"{$block}\"></div>";
                $cleanHtml .= "\n".$marker;
            }
        }

        $assistantMessage = trim((string) ($raw['assistant_message'] ?? 'Desain undangan berhasil diperbarui.'));

        DB::transaction(function () use ($invitation, $cleanHtml, $cleanCss, $preferences, $userMessage, $assistantMessage): void {
            $history = (array) ($invitation->ai_chat_history ?? []);
            $history[] = ['role' => 'user', 'content' => $userMessage];
            $history[] = ['role' => 'assistant', 'content' => $assistantMessage];

            $payload = [
                'custom_html' => $cleanHtml,
                'custom_css' => $cleanCss,
                'ai_chat_history' => array_slice($history, -20),
                'ai_generations_used' => ((int) $invitation->ai_generations_used) + 1,
            ];

            if ($preferences !== null) {
                $payload['ai_preferences'] = $preferences;
            }

            $invitation->update($payload);
        });

        return [
            'html' => $cleanHtml,
            'css' => $cleanCss,
            'assistant_message' => $assistantMessage,
        ];
    }
}

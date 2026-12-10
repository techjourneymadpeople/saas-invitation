<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Support\Facades\Cache;

class InvitationRenderer
{
    public const GUEST_NAME_PLACEHOLDER = '__INVITE_GUEST_NAME__';

    public function __construct(
        protected TemplateSanitizer $sanitizer,
        protected TemplateTokenService $tokenService,
    ) {}

    /**
     * Render HTML dan CSS undangan ter-cache, lalu sisipkan nama tamu personal.
     *
     * @return array{html: string, css: string, token_data: array<string, mixed>, music: array<string, mixed>|null}
     */
    public function render(Invitation $invitation, ?Guest $guest = null): array
    {
        $cached = Cache::remember(
            $this->cacheKey($invitation->id),
            now()->addHours(6),
            fn (): array => $this->compileBasePayload($invitation)
        );

        $guestName = e($guest?->name ?: 'Tamu Undangan');
        $personalizedHtml = str_replace(self::GUEST_NAME_PLACEHOLDER, $guestName, $cached['html']);

        // Sanitasi ulang HTML & CSS saat render untuk pertahanan berlapis
        $sanitizedHtml = $this->sanitizer->sanitizeHtml($personalizedHtml);
        $sanitizedCss = $this->sanitizer->sanitizeCss($cached['css']);

        return [
            'html' => $sanitizedHtml,
            'css' => $sanitizedCss,
            'token_data' => $cached['token_data'],
            'music' => $cached['music'],
        ];
    }

    /**
     * Hapus cache HTML undangan ketika data atau template berubah.
     */
    public static function invalidateCache(Invitation|int $invitation): void
    {
        $id = $invitation instanceof Invitation ? $invitation->id : $invitation;
        Cache::forget("invitation_html:{$id}");
    }

    public function cacheKey(int $invitationId): string
    {
        return "invitation_html:{$invitationId}";
    }

    /**
     * @return array{html: string, css: string, token_data: array<string, mixed>, music: array<string, mixed>|null}
     */
    protected function compileBasePayload(Invitation $invitation): array
    {
        $invitation->loadMissing(['event.sessions', 'templateVersion']);

        $event = $invitation->event;
        $version = $invitation->templateVersion;
        $content = $invitation->content ?? [];

        $tokenData = array_replace_recursive($content, [
            'event' => array_merge($content['event'] ?? [], [
                'title' => $content['event']['title'] ?? ($event?->name ?? $invitation->title),
                'starts_at' => $content['event']['starts_at'] ?? ($event?->starts_at?->toIso8601String() ?? ''),
            ]),
            'guest' => [
                'name' => self::GUEST_NAME_PLACEHOLDER,
            ],
        ]);

        $rawHtml = $version ? $version->sanitizedHtml() : '';
        $rawCss = $version ? $version->sanitizedCss() : '';

        $compiledHtml = $this->tokenService->replaceTokens($rawHtml, $tokenData);
        // Replace placeholder mentah agar tidak ter-double-escape nanti
        $compiledHtml = str_replace(e(self::GUEST_NAME_PLACEHOLDER), self::GUEST_NAME_PLACEHOLDER, $compiledHtml);

        return [
            'html' => $compiledHtml,
            'css' => $rawCss,
            'token_data' => $tokenData,
            'music' => $content['music'] ?? null,
        ];
    }
}

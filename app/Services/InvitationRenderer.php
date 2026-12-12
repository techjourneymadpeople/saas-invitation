<?php

namespace App\Services;

use App\Enums\WishStatus;
use App\Models\GiftAccount;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Wish;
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
            'sessions' => $cached['sessions'] ?? collect(),
            'approved_wishes' => $cached['approved_wishes'] ?? [],
            'gift_accounts' => $cached['gift_accounts'] ?? [],
            'template_thumbnail_url' => $cached['template_thumbnail_url'] ?? null,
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
        $invitation->loadMissing(['event.sessions', 'templateVersion.template']);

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
        $projectData = is_array($version?->project_data) ? $version->project_data : [];
        $bladeView = (($projectData['driver'] ?? null) === 'blade' && ! empty($projectData['view']) && view()->exists((string) $projectData['view']))
            ? (string) $projectData['view']
            : null;

        $compiledHtml = $bladeView === null
            ? $this->tokenService->replaceTokens($rawHtml, $tokenData)
            : '';
        // Replace placeholder mentah agar tidak ter-double-escape nanti
        if ($compiledHtml !== '') {
            $compiledHtml = str_replace(e(self::GUEST_NAME_PLACEHOLDER), self::GUEST_NAME_PLACEHOLDER, $compiledHtml);
        }

        $approvedWishes = $event
            ? Wish::withoutGlobalScopes()
                ->where('tenant_id', $invitation->tenant_id)
                ->where('event_id', $event->id)
                ->where('status', WishStatus::Approved->value)
                ->latest()
                ->limit(20)
                ->get(['id', 'author_name', 'message', 'created_at'])
                ->map(fn (Wish $wish) => [
                    'id' => $wish->id,
                    'author_name' => $wish->author_name,
                    'message' => $wish->message,
                    'created_at_human' => $wish->created_at?->diffForHumans() ?? 'Baru saja',
                ])
                ->all()
            : [];

        $giftAccounts = $event
            ? GiftAccount::withoutGlobalScopes()
                ->where('tenant_id', $invitation->tenant_id)
                ->where('event_id', $event->id)
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('id')
                ->get(['id', 'type', 'provider', 'account_number', 'account_name', 'qris_image_url'])
                ->map(fn (GiftAccount $account) => [
                    'id' => $account->id,
                    'type' => $account->type->value,
                    'provider' => $account->provider,
                    'account_number' => $account->account_number,
                    'account_name' => $account->account_name,
                    'qris_image_url' => $account->qris_image_url,
                ])
                ->all()
            : [];

        return [
            'driver' => $bladeView !== null ? 'blade' : 'html',
            'blade_view' => $bladeView,
            'html' => $compiledHtml,
            'css' => $bladeView !== null ? '' : $rawCss,
            'token_data' => $tokenData,
            'music' => $content['music'] ?? null,
            'sessions' => $event ? $event->sessions : collect(),
            'approved_wishes' => $approvedWishes,
            'gift_accounts' => $giftAccounts,
            'template_thumbnail_url' => $version?->template?->thumbnail_url,
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\WishStatus;
use App\Models\GiftAccount;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Wish;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;

class InvitationRenderer
{
    public const GUEST_NAME_PLACEHOLDER = '__INVITE_GUEST_NAME__';

    public function __construct(
        protected HtmlSanitizer $sanitizer,
    ) {}

    /**
     * Render HTML/CSS undangan ter-cache, lalu sisipkan nama tamu personal & blok dinamis.
     *
     * @return array<string, mixed>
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
            'driver' => 'html',
            'html' => $sanitizedHtml,
            'css' => $sanitizedCss,
            'public_prefix' => null,
            'pack_css_urls' => [],
            'pack_js_urls' => [],
            'json_data' => '{}',
            'token_data' => $cached['token_data'],
            'music' => $cached['music'],
            'sessions' => $cached['sessions'] ?? collect(),
            'approved_wishes' => $cached['approved_wishes'] ?? [],
            'gift_accounts' => $cached['gift_accounts'] ?? [],
            'template_thumbnail_url' => null,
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
     * @return array<string, mixed>
     */
    protected function compileBasePayload(Invitation $invitation): array
    {
        $invitation->loadMissing([
            'event' => fn ($q) => $q->withoutGlobalScopes(),
            'event.sessions' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        $event = $invitation->event;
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

        $compiledHtml = '';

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
            'driver' => 'html',
            'html' => $compiledHtml,
            'css' => '',
            'public_prefix' => null,
            'pack_css_urls' => [],
            'pack_js_urls' => [],
            'token_data' => $tokenData,
            'music' => $content['music'] ?? null,
            'gallery' => $content['gallery'] ?? [],
            'gallery_layout' => $content['gallery_layout'] ?? 'masonry',
            'sessions' => $event ? $event->sessions : collect(),
            'approved_wishes' => $approvedWishes,
            'gift_accounts' => $giftAccounts,
            'template_thumbnail_url' => null,
        ];
    }

    /**
     * Ganti penanda <div data-block="..."></div> dengan komponen dinamis platform.
     *
     * @param  array<string, mixed>  $context
     */
    protected function hydrateDataBlocks(string $html, array $context): string
    {
        return (string) preg_replace_callback(
            '/<div\b([^>]*)\bdata-block=["\']([a-z0-9_\-]+)["\']([^>]*)>\s*<\/div>/i',
            function (array $match) use ($context): string {
                $attrs = $match[1].' '.$match[3];
                if (preg_match('/\bdata-layout=["\']([a-z0-9_\-]+)["\']/i', $attrs, $layoutMatch)) {
                    $context['block_layout'] = $layoutMatch[1];
                }

                return $this->renderDynamicBlock($match[2], $context);
            },
            $html
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function renderDynamicBlock(string $blockName, array $context): string
    {
        $invitation = $context['invitation'];
        $event = $context['event'];
        $guest = $context['guest'];
        $tokenData = $context['token_data'] ?? [];
        $sessions = $context['sessions'] ?? collect();
        $music = $context['music'] ?? null;
        $isDemo = (bool) ($context['is_demo'] ?? false);

        return match ($blockName) {
            'countdown' => Blade::render(
                '<x-invitation.countdown :target-date="$targetDate" />',
                ['targetDate' => data_get($tokenData, 'event.starts_at')]
            ),
            'sessions' => Blade::render(
                '<x-invitation.sessions :sessions="$sessions" />',
                ['sessions' => $sessions]
            ),
            'map' => Blade::render(
                '<x-invitation.map :venue-name="$venueName" />',
                ['venueName' => data_get($tokenData, 'event.location', $sessions->first()?->venue_name ?? ($event?->name ?? 'Lokasi Acara'))]
            ),
            'rsvp' => (! $isDemo && $invitation)
                ? Blade::render(
                    '<x-invitation.rsvp :invitation-slug="$slug" :guest-code="$guestCode" :guest-name="$guestName" :sessions="$sessions" />',
                    [
                        'slug' => $invitation->slug,
                        'guestCode' => $guest?->code,
                        'guestName' => $guest?->name,
                        'sessions' => $sessions,
                    ]
                )
                : '',
            'wishes' => (! $isDemo && $invitation)
                ? Blade::render(
                    '<x-invitation.wishes :invitation-slug="$slug" :guest-code="$guestCode" :guest-name="$guestName" :wishes="$wishes" />',
                    [
                        'slug' => $invitation->slug,
                        'guestCode' => $guest?->code,
                        'guestName' => $guest?->name,
                        'wishes' => $context['approved_wishes'] ?? [],
                    ]
                )
                : '',
            'gift' => Blade::render(
                '<x-invitation.gift :accounts="$accounts" />',
                ['accounts' => $context['gift_accounts'] ?? []]
            ),
            'gallery' => Blade::render(
                '<x-invitation.gallery :layout="$layout" :images="$images" />',
                [
                    'layout' => $context['block_layout'] ?? ($context['gallery_layout'] ?? 'masonry'),
                    'images' => $context['gallery'] ?? [],
                ]
            ),
            'qr_ticket', 'qr-ticket' => Blade::render(
                '<x-invitation.qr-ticket :guest="$guest" />',
                ['guest' => $guest]
            ),
            'music' => ! empty($music)
                ? Blade::render(
                    '<x-invitation.music :title="$title" :src="$src" :autoplay="$autoplay" :loop="$loop" />',
                    [
                        'title' => $music['title'] ?? 'Musik Latar',
                        'src' => $music['url'] ?? null,
                        'autoplay' => (bool) ($music['autoplay'] ?? true),
                        'loop' => (bool) ($music['loop'] ?? true),
                    ]
                )
                : '',
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $tokenData
     */
    protected function buildEscapedJsonPayload(array $tokenData, string $guestName, Collection $sessions): string
    {
        $safePayload = [
            'couple' => $tokenData['couple'] ?? [],
            'event' => $tokenData['event'] ?? [],
            'invitation' => $tokenData['invitation'] ?? [],
            'content' => $tokenData['content'] ?? [],
            'guest' => ['name' => $guestName],
            'sessions_count' => $sessions->count(),
        ];

        $encoded = json_encode(
            $safePayload,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '{}';
    }
}

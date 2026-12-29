<?php

namespace App\Services;

use App\Enums\WishStatus;
use App\Models\GiftAccount;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\TemplateVersion;
use App\Models\Wish;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;

class InvitationRenderer
{
    public const GUEST_NAME_PLACEHOLDER = '__INVITE_GUEST_NAME__';

    public function __construct(
        protected HtmlSanitizer $sanitizer,
        protected TokenService $tokenService,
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
        $hydratedHtml = $this->hydrateDataBlocks($sanitizedHtml, [
            'invitation' => $invitation,
            'event' => $invitation->event,
            'guest' => $guest,
            'token_data' => $cached['token_data'],
            'sessions' => $cached['sessions'] ?? collect(),
            'approved_wishes' => $cached['approved_wishes'] ?? [],
            'gift_accounts' => $cached['gift_accounts'] ?? [],
            'gallery' => $cached['gallery'] ?? [],
            'gallery_layout' => $cached['gallery_layout'] ?? 'masonry',
            'music' => $cached['music'] ?? null,
            'is_demo' => false,
        ]);

        return [
            'driver' => 'html',
            'html' => $hydratedHtml,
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
     * Render pratinjau/demo Master Template dengan data contoh (tanpa data tenant/tamu nyata).
     *
     * @param  array<string, mixed>  $sampleData
     * @return array{html: string, css: string, sample_data: array<string, mixed>}
     */
    public function renderTemplateVersionPreview(TemplateVersion $version, array $sampleData = []): array
    {
        $projectData = is_array($version->project_data) ? $version->project_data : [];
        $mergedSample = array_replace_recursive(
            is_array($projectData['sample'] ?? null) ? $projectData['sample'] : [],
            $sampleData
        );

        if (data_get($mergedSample, 'guest.name') === null) {
            data_set($mergedSample, 'guest.name', 'Tamu Undangan (Demo)');
        }

        $compiledHtml = $this->tokenService->replaceTokens($version->sanitizedHtml(), $mergedSample);
        $sanitizedHtml = $this->sanitizer->sanitizeHtml($compiledHtml);

        $demoGallery = $mergedSample['gallery'] ?? [
            ['url' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80', 'caption' => 'Momen Bahagia'],
            ['url' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=800&q=80', 'caption' => 'Pre-Wedding'],
        ];

        $hydratedHtml = $this->hydrateDataBlocks($sanitizedHtml, [
            'invitation' => null,
            'event' => null,
            'guest' => null,
            'token_data' => $mergedSample,
            'sessions' => collect(),
            'approved_wishes' => [],
            'gift_accounts' => [],
            'gallery' => $demoGallery,
            'gallery_layout' => $mergedSample['gallery_layout'] ?? 'masonry',
            'music' => null,
            'is_demo' => true,
        ]);

        return [
            'html' => $hydratedHtml,
            'css' => $version->sanitizedCss(),
            'sample_data' => $mergedSample,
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
            'templateVersion.template',
        ]);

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

        $hasCustomAi = trim((string) $invitation->custom_html) !== '';
        $rawHtml = $hasCustomAi
            ? $this->sanitizer->sanitizeHtml((string) $invitation->custom_html)
            : ($version ? $version->sanitizedHtml() : '');
        $rawCss = $hasCustomAi
            ? $this->sanitizer->sanitizeCss((string) ($invitation->custom_css ?? ''))
            : ($version ? $version->sanitizedCss() : '');

        $compiledHtml = $this->tokenService->replaceTokens($rawHtml, $tokenData);
        $compiledHtml = str_replace(e(self::GUEST_NAME_PLACEHOLDER), self::GUEST_NAME_PLACEHOLDER, $compiledHtml);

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
            'css' => $rawCss,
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
            'template_thumbnail_url' => $version?->template?->thumbnail_url,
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

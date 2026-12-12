<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\InviteStatus;
use App\Models\Guest;
use App\Models\Invitation;
use App\Services\InvitationRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicInvitationController extends Controller
{
    public function show(Request $request, string $slug, InvitationRenderer $renderer): Response
    {
        // Rute publik mencari undangan berdasarkan slug unik global lintas tenant
        $invitation = Invitation::withoutGlobalScopes()
            ->with(['event' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('slug', $slug)
            ->first();

        if (! $invitation || ! $invitation->event) {
            return $this->applySecurityHeaders(
                response()->view('public.unavailable', [
                    'reason' => 'not_found',
                    'title' => 'Undangan Tidak Ditemukan',
                    'message' => 'Tautan undangan yang Anda buka tidak ditemukan atau sudah dihapus.',
                    'eventName' => null,
                ], 404)
            );
        }

        $event = $invitation->event;
        if (
            in_array($event->status, [EventStatus::Archived, EventStatus::Expired], true)
            || ($event->expires_at !== null && $event->expires_at->isPast())
        ) {
            return $this->applySecurityHeaders(
                response()->view('public.unavailable', [
                    'reason' => 'expired',
                    'title' => 'Undangan Kedaluwarsa',
                    'message' => 'Masa aktif undangan ini telah berakhir dan tidak lagi dapat diakses.',
                    'eventName' => $event->name,
                ], 404)
            );
        }

        if (! $invitation->is_published) {
            return $this->applySecurityHeaders(
                response()->view('public.unavailable', [
                    'reason' => 'unpublished',
                    'title' => 'Undangan Tidak Tersedia',
                    'message' => 'Undangan ini sedang ditarik atau belum diterbitkan oleh pemilik acara.',
                    'eventName' => $event->name,
                ], 404)
            );
        }

        $guest = null;
        $guestCode = trim((string) $request->query('to', ''));

        if ($guestCode !== '') {
            // Pencarian tamu dikunci ke tenant_id dan event_id undangan ini agar data tamu acara lain tidak bocor
            $guest = Guest::withoutGlobalScopes()
                ->where('tenant_id', $invitation->tenant_id)
                ->where('event_id', $invitation->event_id)
                ->where('code', $guestCode)
                ->first();

            if ($guest && $guest->invite_status !== InviteStatus::Opened) {
                $guest->forceFill(['invite_status' => InviteStatus::Opened])->save();
            }
        }

        return $this->renderInvitationView($invitation, $guest, $renderer, false);
    }

    public function preview(Request $request, string $slug, InvitationRenderer $renderer): Response
    {
        $invitation = Invitation::withoutGlobalScopes()
            ->with(['event' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('slug', $slug)
            ->first();

        $token = trim((string) $request->query('token', ''));

        if (! $invitation || ! $invitation->event || ! $invitation->hasValidPreviewToken($token)) {
            return $this->applySecurityHeaders(
                response()->view('public.unavailable', [
                    'reason' => 'not_found',
                    'title' => 'Tautan Pratinjau Tidak Valid',
                    'message' => 'Tautan pratinjau tidak ditemukan, sudah dicabut, atau telah kedaluwarsa.',
                    'eventName' => $invitation?->event?->name,
                ], 404)
            );
        }

        $response = $this->renderInvitationView($invitation, null, $renderer, true);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    protected function renderInvitationView(
        Invitation $invitation,
        ?Guest $guest,
        InvitationRenderer $renderer,
        bool $isPreviewMode = false,
    ): Response {
        $event = $invitation->event;
        $rendered = $renderer->render($invitation, $guest);
        $tokenData = $rendered['token_data'];

        $ogTitle = $invitation->title ?: $event->name;
        $ogDescription = data_get($tokenData, 'invitation.greeting')
            ?: "Undangan {$event->type->label()} — {$event->name}";
        $rawImage = data_get($tokenData, 'couple.photo')
            ?: $rendered['template_thumbnail_url']
            ?: web_setting('meta_og_image', '/og-image.jpg');
        $ogImage = str_starts_with((string) $rawImage, 'http')
            ? (string) $rawImage
            : url('/'.ltrim((string) $rawImage, '/'));

        $response = response()->view('public.invitation', [
            'invitation' => $invitation,
            'event' => $event,
            'guest' => $guest,
            'sessions' => $rendered['sessions'],
            'driver' => $rendered['driver'] ?? 'html',
            'packCssUrls' => $rendered['pack_css_urls'] ?? [],
            'packJsUrls' => $rendered['pack_js_urls'] ?? [],
            'packJsonData' => $rendered['json_data'] ?? '{}',
            'renderedHtml' => $rendered['html'],
            'renderedCss' => $rendered['css'],
            'tokenData' => $tokenData,
            'music' => $rendered['music'],
            'approvedWishes' => $rendered['approved_wishes'],
            'giftAccounts' => $rendered['gift_accounts'],
            'ogTitle' => $ogTitle,
            'ogDescription' => $ogDescription,
            'ogImage' => $ogImage,
            'isPreviewMode' => $isPreviewMode,
        ]);

        return $this->applySecurityHeaders($response, $rendered['public_prefix'] ?? null);
    }

    protected function applySecurityHeaders(Response $response, ?string $packPrefix = null): Response
    {
        $packJsSource = $packPrefix ? ' '.rtrim($packPrefix, '/').'/js/' : '';
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$packJsSource}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' https: data: blob:",
            "media-src 'self' https: blob:",
            'frame-src https://maps.google.com https://www.google.com',
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}

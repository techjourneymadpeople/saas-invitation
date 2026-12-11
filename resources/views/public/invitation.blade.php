<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ogTitle }}</title>

    <!-- Open Graph / WhatsApp Preview -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    @vite(['resources/css/app.css', 'resources/js/public-invitation.js'])
    @if ($renderedCss !== '')
        <style>{!! $renderedCss !!}</style>
    @endif
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <main class="mx-auto w-full max-w-[430px] min-h-screen bg-white shadow-sm overflow-x-hidden">
        @if ($renderedHtml !== '')
            <div class="w-full overflow-x-hidden">
                {!! $renderedHtml !!}
            </div>
        @endif

        <x-invitation.cover
            :title="data_get($tokenData, 'couple.names', $event->name)"
            :subtitle="data_get($tokenData, 'event.title', $event->type->label())"
            :guest-name="$guest?->name ?: 'Tamu Undangan'"
            :cover-image="data_get($tokenData, 'couple.photo')"
        />

        @php
            $resolvedSessions = $sessions ?? $event->sessions;
        @endphp
        <div id="invitation-content" class="flex flex-col">
            <x-invitation.countdown :target-date="data_get($tokenData, 'event.starts_at')" />
            <x-invitation.sessions :sessions="$resolvedSessions" />
            <x-invitation.map :venue-name="data_get($tokenData, 'event.location', $resolvedSessions->first()?->venue_name ?? $event->name)" />
            <x-invitation.rsvp
                :invitation-slug="$invitation->slug"
                :guest-code="$guest?->code"
                :guest-name="$guest?->name"
                :sessions="$resolvedSessions"
            />
            <x-invitation.wishes
                :invitation-slug="$invitation->slug"
                :guest-code="$guest?->code"
                :guest-name="$guest?->name"
                :wishes="$approvedWishes ?? []"
            />
            <x-invitation.gift :accounts="$giftAccounts ?? []" />
            <x-invitation.qr-ticket :guest="$guest" />
            @if ($music)
                <x-invitation.music
                    :title="$music['title'] ?? 'Musik Latar'"
                    :src="$music['url'] ?? null"
                    :autoplay="(bool) ($music['autoplay'] ?? true)"
                    :loop="(bool) ($music['loop'] ?? true)"
                />
            @endif
        </div>
    </main>
</body>
</html>

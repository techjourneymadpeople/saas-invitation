<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-200">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau: {{ $invitation?->title ?: $event->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($renderedCss !== '')
        <style>{!! $renderedCss !!}</style>
    @endif
</head>
<body class="min-h-screen py-6 px-3 text-slate-800 antialiased">
    <div class="mx-auto max-w-md mb-4 flex items-center justify-between gap-2 bg-white px-4 py-2.5 rounded-2xl shadow-xs">
        <span class="text-xs font-bold text-slate-700 truncate">Pratinjau Data Asli: {{ $invitation?->title ?: $event->name }}</span>
        <div class="flex items-center gap-1.5 shrink-0">
            <a href="{{ route('app.events.invitation.preview', [$event, 'width' => 360]) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $width === 360 ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700' }}">360px</a>
            <a href="{{ route('app.events.invitation.preview', [$event, 'width' => 390]) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $width === 390 ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700' }}">390px</a>
        </div>
    </div>

    <div
        class="mx-auto bg-white shadow-xl rounded-3xl overflow-x-hidden border border-slate-200"
        style="width: 100%; max-width: {{ $width }}px;"
    >
        @if ($renderedHtml !== '')
            <div class="w-full overflow-x-hidden">
                {!! $renderedHtml !!}
            </div>
        @endif

        <x-invitation.cover
            :title="data_get($tokenData, 'couple.names', $event->name)"
            :subtitle="data_get($tokenData, 'event.title', $event->type->label())"
            :guest-name="data_get($tokenData, 'guest.name', 'Tamu Undangan')"
            :cover-image="data_get($tokenData, 'couple.photo')"
        />

        <div id="invitation-content" class="flex flex-col">
            <x-invitation.countdown :target-date="data_get($tokenData, 'event.starts_at')" />
            <x-invitation.sessions :sessions="$event->sessions" />
            <x-invitation.map :venue-name="data_get($tokenData, 'event.location', $event->sessions->first()?->venue_name ?? $event->name)" />
            <x-invitation.rsvp :sessions="$event->sessions" />
            <x-invitation.wishes />
            <x-invitation.gift />
            @if ($music)
                <x-invitation.music
                    :title="$music['title'] ?? 'Musik Latar'"
                    :src="$music['url'] ?? null"
                    :autoplay="(bool) ($music['autoplay'] ?? true)"
                    :loop="(bool) ($music['loop'] ?? true)"
                />
            @endif
        </div>
    </div>
</body>
</html>

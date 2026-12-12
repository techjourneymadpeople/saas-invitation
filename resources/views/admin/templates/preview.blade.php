<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-200">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau: {{ $template->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @foreach ($packCssUrls ?? [] as $cssUrl)
        <link rel="stylesheet" href="{{ $cssUrl }}">
    @endforeach
    @if ($renderedCss !== '')
        <style>{!! $renderedCss !!}</style>
    @endif
</head>
<body class="min-h-screen py-6 px-3 text-slate-800 antialiased">
    <div class="mx-auto max-w-md mb-4 flex items-center justify-between gap-2 bg-white px-4 py-2.5 rounded-2xl shadow-xs">
        <span class="text-xs font-bold text-slate-700 truncate">Pratinjau: {{ $template->name }}</span>
        <div class="flex items-center gap-1.5 shrink-0">
            <a href="{{ route('admin.templates.preview', [$template, 'width' => 360]) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $width === 360 ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700' }}">360px</a>
            <a href="{{ route('admin.templates.preview', [$template, 'width' => 390]) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $width === 390 ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700' }}">390px</a>
        </div>
    </div>

    <div
        class="mx-auto bg-white shadow-xl rounded-3xl overflow-x-hidden border border-slate-200"
        style="width: 100%; max-width: {{ $width }}px;"
    >
        @if (($driver ?? 'html') === 'html_pack')
            <script type="application/json" id="invitation-data">{!! $packJsonData ?? '{}' !!}</script>
            <div class="w-full overflow-x-hidden">
                {!! $renderedHtml !!}
            </div>
            @foreach ($packJsUrls ?? [] as $jsUrl)
                <script src="{{ $jsUrl }}" defer></script>
            @endforeach
        @else
            @if ($renderedHtml !== '')
                <div class="prose-none w-full overflow-x-hidden">
                    {!! $renderedHtml !!}
                </div>
            @endif

            <x-invitation.cover
                :title="$sampleData['couple']['names']"
                :subtitle="$sampleData['event']['title']"
                :guest-name="$sampleData['guest']['name']"
            />
            <div id="invitation-content" class="flex flex-col">
                <x-invitation.countdown :target-date="$sampleData['event']['starts_at']" />
                <x-invitation.sessions :sessions="$sampleSessions" />
                <x-invitation.gallery layout="masonry" :images="$sampleGallery" />
                <x-invitation.map :venue-name="$sampleData['event']['location']" />
                <x-invitation.rsvp :sessions="$sampleSessions" />
                <x-invitation.wishes />
                <x-invitation.gift />
                <x-invitation.music />
            </div>
        @endif
    </div>
</body>
</html>

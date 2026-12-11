@props([
    'title' => config('app.name', 'SaaS Undangan Digital'),
    'description' => 'Platform undangan digital modern untuk pernikahan, khitan, acara keluarga, WO, dan reseller.',
    'canonical' => null,
    'ogImage' => null,
    'ogType' => 'website',
    'headerMenus' => collect(),
    'footerMenus' => collect(),
])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical ?: url()->current() }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical ?: url()->current() }}">
    <meta property="og:image" content="{{ $ogImage ?: url('/og-image.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">

    @vite(['resources/css/app.css', 'resources/js/public-invitation.js'])

    @php
        $orgJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => url('/'),
            'logo' => url('/logo.svg'),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($orgJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('jsonld')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    @php
        $navItems = $headerMenus->isNotEmpty()
            ? $headerMenus->map(fn ($m) => ['title' => $m->title, 'href' => $m->resolved_url])
            : collect([
                ['title' => 'Beranda', 'href' => route('home')],
                ['title' => 'Fitur', 'href' => route('marketing.features')],
                ['title' => 'Harga', 'href' => route('marketing.pricing')],
                ['title' => 'Template', 'href' => route('marketing.templates')],
                ['title' => 'Blog', 'href' => route('marketing.blog')],
                ['title' => 'Kontak', 'href' => route('marketing.contact')],
            ]);

        $footerItems = $footerMenus->isNotEmpty()
            ? $footerMenus->map(fn ($m) => ['title' => $m->title, 'href' => $m->resolved_url])
            : $navItems;

        $gaId = config('services.google_analytics.measurement_id') ?: env('GA4_MEASUREMENT_ID', '');
    @endphp

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5">
            <a href="{{ route('home') }}" class="text-lg font-extrabold tracking-tight text-slate-900">
                {{ config('app.name') }}
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-700">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}" class="hover:text-sky-600 transition">{{ $item['title'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="px-3 py-2 text-xs font-semibold text-slate-700 hover:text-slate-900">
                    Masuk
                </a>
                <a
                    href="{{ route('register') }}"
                    onclick="window.trackMarketingEvent && window.trackMarketingEvent('sign_up_click', { location: 'header' })"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                >
                    Daftar Gratis
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('success'))
            <div class="mx-auto max-w-6xl px-4 pt-4">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white mt-16">
        <div class="mx-auto max-w-6xl px-4 py-10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Seluruh hak cipta dilindungi.</p>
            <div class="flex flex-wrap items-center gap-4">
                @foreach ($footerItems as $item)
                    <a href="{{ $item['href'] }}" class="hover:text-slate-800">{{ $item['title'] }}</a>
                @endforeach
                <a href="{{ route('marketing.sitemap') }}" class="hover:text-slate-800">Sitemap</a>
            </div>
        </div>
    </footer>

    {{-- Cookie Consent & GA4 Event Tracking (aktif hanya jika disetujui pengunjung) --}}
    <div
        x-data="{
            consent: localStorage.getItem('cookie_consent') || '',
            accept() {
                localStorage.setItem('cookie_consent', 'accepted');
                this.consent = 'accepted';
                window.initMarketingGa && window.initMarketingGa();
            },
            decline() {
                localStorage.setItem('cookie_consent', 'declined');
                this.consent = 'declined';
            }
        }"
        x-init="if (consent === 'accepted') { window.initMarketingGa && window.initMarketingGa(); }"
        x-show="consent === ''"
        x-cloak
        class="fixed bottom-4 left-4 right-4 z-50 mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-4 shadow-lg"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600">
            <p>Kami menggunakan cookie analitik (GA4) untuk meningkatkan pengalaman Anda.</p>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="decline()" class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-600 hover:bg-slate-50">
                    Tolak
                </button>
                <button type="button" @click="accept()" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white hover:bg-slate-800">
                    Setuju
                </button>
            </div>
        </div>
    </div>

    <script>
        window.initMarketingGa = function () {
            const gaId = @json($gaId);
            if (!gaId || window.__gaLoaded) return;
            window.__gaLoaded = true;
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', gaId);
            const s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
            document.head.appendChild(s);
        };

        window.trackMarketingEvent = function (name, params) {
            if (localStorage.getItem('cookie_consent') !== 'accepted') return;
            if (typeof window.gtag === 'function') {
                window.gtag('event', name, params || {});
            }
        };
    </script>
</body>
</html>

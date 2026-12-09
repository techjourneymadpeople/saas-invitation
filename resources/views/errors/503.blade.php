@php
    try {
        $website = app(\App\Settings\WebSettings::class);
        $branding = app(\App\Settings\AdminBrandingSettings::class);
        $system = app(\App\Settings\SystemSettings::class);
    } catch (\Throwable $e) {
        $website = null;
        $branding = null;
        $system = null;
    }

    $appName = $branding->app_name ?? config('app.name', 'MAD Panel');
    $companyName = $website->organization_name ?? ($branding->vendor_name ?? 'Tech Journey Mad People');
    $message = $system->maintenance_message ?? 'Sistem website sedang dalam pemeliharaan rutin untuk peningkatan performa. Kami akan segera kembali melayani Anda.';
    $supportEmail = $website->contact_email ?? null;
    $supportPhone = $website->contact_phone ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mode Pemeliharaan (Maintenance) - {{ $appName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-white to-sky-50/40 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-[#00B7FF]/20 selection:text-[#00B7FF]">

    <!-- Top Header / Brand -->
    <header class="w-full max-w-6xl mx-auto px-6 py-8 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-[#00B7FF] to-[#FF8383] p-0.5 shadow-md shadow-[#00B7FF]/20 flex items-center justify-center shrink-0">
                <div class="w-full h-full bg-white rounded-[14px] flex items-center justify-center p-1.5">
                    <img src="{{ asset('logo.svg') }}" alt="Logo" class="w-full h-full object-contain">
                </div>
            </div>
            <div>
                <span class="text-base font-black tracking-tight bg-gradient-to-r from-[#00B7FF] to-[#FF8383] bg-clip-text text-transparent block leading-tight">
                    {{ $appName }}
                </span>
                <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase block">
                    {{ $companyName }}
                </span>
            </div>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-700 text-xs font-semibold">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            <span>Maintenance Mode</span>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="w-full max-w-2xl mx-auto px-6 py-12 text-center my-auto">
        <!-- Floating Illustration / Icon -->
        <div class="relative w-24 h-24 mx-auto mb-8">
            <div class="absolute inset-0 rounded-3xl bg-gradient-to-tr from-[#00B7FF]/20 to-[#FF8383]/20 blur-xl"></div>
            <div class="relative w-full h-full rounded-3xl bg-white border border-slate-200/80 shadow-xl shadow-slate-200/50 flex items-center justify-center text-amber-500">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>

        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider text-[#00B7FF] bg-[#00B7FF]/10 mb-4">
            HTTP 503 • Pemeliharaan Sistem
        </span>

        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mb-4">
            Sedang Dalam Pemeliharaan
        </h1>

        <p class="text-base text-slate-600 leading-relaxed max-w-lg mx-auto mb-8">
            {{ $message }}
        </p>

        <!-- Information Card -->
        <div class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-lg shadow-slate-100/80 text-left space-y-4 max-w-md mx-auto">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                Pusat Informasi & Kontak
            </h3>

            @if ($supportEmail)
                <div class="flex items-center gap-3 text-xs text-slate-700">
                    <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Email Bantuan</span>
                        <a href="mailto:{{ $supportEmail }}" class="font-semibold text-[#00B7FF] hover:underline">{{ $supportEmail }}</a>
                    </div>
                </div>
            @endif

            @if ($supportPhone)
                <div class="flex items-center gap-3 text-xs text-slate-700">
                    <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Telepon / WhatsApp</span>
                        <span class="font-semibold text-slate-800">{{ $supportPhone }}</span>
                    </div>
                </div>
            @endif

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>Tim Administrator?</span>
                <a href="{{ url('/admin') }}" class="font-bold text-[#00B7FF] hover:text-[#0096D6] transition-colors">
                    Login Admin Panel &rarr;
                </a>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-6xl mx-auto px-6 py-6 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} {{ $companyName }}. Hak Cipta Dilindungi.
    </footer>

</body>
</html>

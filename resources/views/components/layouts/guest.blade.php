@props([
    'title' => 'Autentikasi',
    'maxWidth' => 'max-w-md',
])

@php
    $guestLogo = !empty($branding->logo_light) ? $branding->logo_light : (!empty($website->site_logo) ? $website->site_logo : asset('logo.svg'));
    $guestAppName = !empty($branding->app_name) ? $branding->app_name : config('app.name', 'MAD PANEL');
    $vendorName = !empty($branding->vendor_name) ? $branding->vendor_name : ($website->organization_name ?: 'Tech Journey Mad People');
    $vendorUrl = !empty($branding->vendor_url) ? $branding->vendor_url : ($website->site_url ?: 'https://madtech.my.id');
    $footerText = !empty($branding->auth_footer_text) ? $branding->auth_footer_text : (!empty($branding->copyright_text) ? $branding->copyright_text : ($website->copyright_text ?: ($website->organization_name ?: 'Tech Journey Mad People')));
    $hasBgImage = !empty($branding->auth_background_image);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <x-head-meta :title="$title" />
</head>
<body
    class="min-h-screen antialiased text-slate-800 bg-gradient-to-b from-slate-50 via-white to-slate-100/80 relative overflow-x-hidden flex flex-col justify-between"
    @if($hasBgImage)
        style="background: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.7)), url('{{ $branding->auth_background_image }}') center/cover no-repeat fixed;"
    @endif
>
    <!-- Ambient Background Glowing Blobs (Light Tone) -->
    @if(!$hasBgImage)
        <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
            <div class="absolute -top-40 -left-40 w-80 h-80 sm:w-96 sm:h-96 rounded-full blur-3xl opacity-20 bg-cyan-500"></div>
            <div class="absolute -bottom-40 -right-40 w-80 h-80 sm:w-96 sm:h-96 rounded-full blur-3xl opacity-20 bg-rose-500"></div>
        </div>
    @endif

    <!-- Top Nav Header -->
    <header class="relative z-10 p-4 sm:p-6 lg:py-3.5 flex items-center justify-between max-w-6xl w-full mx-auto shrink-0">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl p-0.5 shadow-md bg-gradient-to-tr from-cyan-500 to-rose-400">
                <div class="w-full h-full bg-white rounded-[10px] flex items-center justify-center p-1.5 shadow-xs overflow-hidden">
                    <img src="{{ $guestLogo }}" alt="{{ $guestAppName }}" class="w-full h-full object-contain">
                </div>
            </div>
            <span class="text-base sm:text-lg font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-cyan-500 to-rose-400 {{ $hasBgImage ? 'drop-shadow-sm' : '' }}">
                {{ $guestAppName }}
            </span>
        </a>

        <a
            href="{{ $vendorUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="text-xs font-semibold {{ $hasBgImage ? 'text-slate-200 hover:text-white' : 'text-slate-500 hover:text-slate-800' }} transition-colors flex items-center gap-1.5"
        >
            <span>{{ $vendorName }}</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        </a>
    </header>

    <!-- Main Container -->
    <main class="relative z-10 w-full {{ $maxWidth }} mx-auto px-4 py-4 sm:p-6 my-auto flex flex-col justify-center grow">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="relative z-10 p-3 sm:p-4 lg:py-2.5 text-center text-xs {{ $hasBgImage ? 'text-slate-300' : 'text-slate-400' }} shrink-0">
        <p>&copy; {{ date('Y') }} <a href="{{ $vendorUrl }}" target="_blank" class="font-bold text-cyan-600 hover:underline">{{ $footerText }}</a>. All rights reserved.</p>
    </footer>

    <x-toast />
</body>
</html>

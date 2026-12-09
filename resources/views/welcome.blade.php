<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <x-head-meta :title="$website->site_name ?? 'Selamat Datang'" />
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 selection:bg-cyan-500/25 selection:text-cyan-300 antialiased overflow-x-hidden flex flex-col justify-between relative font-sans">

    <!-- Ambient Visual Glow Orbs (Modern Glassmorphic Dark Theme) -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <div class="absolute -top-40 -left-40 w-96 sm:w-[650px] h-96 sm:h-[650px] bg-gradient-to-tr from-cyan-600/15 via-blue-600/10 to-transparent rounded-full blur-[140px]"></div>
        <div class="absolute top-1/3 -right-48 w-80 sm:w-[550px] h-80 sm:h-[550px] bg-gradient-to-bl from-purple-600/15 via-pink-600/10 to-transparent rounded-full blur-[140px]"></div>
        <div class="absolute -bottom-40 left-1/4 w-96 sm:w-[600px] h-96 sm:h-[600px] bg-gradient-to-tr from-indigo-600/15 via-cyan-600/10 to-transparent rounded-full blur-[150px]"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#1e293b08_1px,transparent_1px),linear-gradient(to_bottom,#1e293b08_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]"></div>
    </div>

    <!-- Public Website Maintenance Mode Alert (Conditional from WebSettings) -->
    @if ($website->maintenance_enabled)
        <div class="relative z-50 bg-gradient-to-r from-amber-500/20 via-orange-500/20 to-amber-500/20 border-b border-amber-500/30 backdrop-blur-md px-4 py-3 text-center">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-2.5 text-xs sm:text-sm font-semibold text-amber-200">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-amber-500/20 text-amber-400 shrink-0 animate-pulse">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
                <span>
                    <strong>{{ $website->maintenance_title ?: 'Mode Pemeliharaan Website Aktif' }}</strong>: 
                    {{ $website->maintenance_message ?: 'Sistem sedang dalam proses pembaruan berkala.' }}
                    @if ($website->maintenance_estimated_end)
                        <span class="text-amber-300 font-normal ml-1">
                            (Estimasi selesai: {{ format_datetime($website->maintenance_estimated_end) }})
                        </span>
                    @endif
                </span>
            </div>
        </div>
    @endif

    <!-- Navigation Bar -->
    <header class="relative z-20 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex items-center justify-between shrink-0">
        <!-- Brand Identity -->
        <a href="{{ route('home') }}" class="group flex items-center gap-3.5 transition-transform hover:scale-[1.01]">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-cyan-500 via-blue-500 to-indigo-600 p-0.5 shadow-lg shadow-cyan-500/20 flex items-center justify-center transition-all group-hover:shadow-cyan-500/30">
                <div class="w-full h-full bg-slate-900 rounded-[14px] flex items-center justify-center p-2 overflow-hidden">
                    @if (!empty($website->site_logo))
                        <img src="{{ $website->site_logo }}" alt="{{ $website->site_name }}" class="w-full h-full object-contain">
                    @elseif (!empty($branding->logo_light))
                        <img src="{{ $branding->logo_light }}" alt="{{ $branding->app_name }}" class="w-full h-full object-contain">
                    @else
                        <svg class="w-6 h-6 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    @endif
                </div>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-base sm:text-lg font-black tracking-tight text-white group-hover:text-cyan-400 transition-colors">
                        {{ $website->site_name ?: ($branding->app_name ?? 'Admin Panel') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                        v12
                    </span>
                </div>
                <span class="text-[11px] font-medium text-slate-400 tracking-wide block truncate max-w-[200px] sm:max-w-xs">
                    {{ $website->organization_name ?: ($branding->app_tagline ?? 'Modern Laravel Boilerplate') }}
                </span>
            </div>
        </a>

        <!-- Desktop Navigation Links -->
        <nav class="hidden md:flex items-center gap-7 text-xs font-semibold text-slate-300">
            <a href="#fitur" class="hover:text-cyan-400 transition-colors">Modul Sistem</a>
            <a href="#media-spec" class="hover:text-cyan-400 transition-colors">Media Library</a>
            <a href="#keamanan" class="hover:text-cyan-400 transition-colors">Keamanan & RBAC</a>
            <a href="#kontak" class="hover:text-cyan-400 transition-colors">Kontak</a>
        </nav>

        <!-- Right Side Auth Actions -->
        <div class="flex items-center gap-3">
            @auth
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/25 transition-all flex items-center gap-2"
                >
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Dashboard Admin</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="px-4 py-2.5 rounded-xl bg-slate-900/80 hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-800 text-xs font-bold transition-all shadow-sm"
                >
                    Masuk (Login)
                </a>
                <a
                    href="{{ route('login') }}"
                    class="hidden sm:inline-flex px-4.5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/25 transition-all items-center gap-1.5"
                >
                    <span>Akses Panel</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endauth
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="relative z-10 w-full grow flex flex-col justify-center">

        <!-- Hero Section -->
        <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12 sm:pt-10 sm:pb-16 text-center">
            <!-- Pill Indicator -->
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-slate-800 shadow-inner mb-6 text-xs text-slate-300">
                <span class="flex h-2 w-2 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-500"></span>
                </span>
                <span>Laravel 12 Engine &bull; White Label Ready &bull; Cloudflare R2</span>
            </div>

            <!-- Main Heading with Semantic H1 for SEO -->
            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight leading-[1.15] max-w-4xl mx-auto mb-5">
                Pusat Kendali & Tata Kelola untuk <br class="hidden sm:inline">
                <span class="bg-gradient-to-r from-cyan-400 via-sky-300 to-blue-500 bg-clip-text text-transparent">
                    {{ $website->site_name ?: ($branding->app_name ?? 'Aplikasi Digital Anda') }}
                </span>
            </h1>

            <!-- Subtitle Description -->
            <p class="text-sm sm:text-base text-slate-400 max-w-2xl mx-auto mb-8 leading-relaxed">
                {{ $website->site_description ?: ($branding->app_description ?? 'Boilerplate Admin Panel Laravel yang tangguh dengan manajemen media multi-tipe, sistem keamanan Role & Permission, integrasi Cloudflare R2, dan pengaturan White Label lengkap.') }}
            </p>

            <!-- CTA Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 mb-14">
                @auth
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-gradient-to-r from-cyan-500 via-blue-600 to-indigo-600 hover:opacity-95 text-white font-bold text-sm shadow-xl shadow-cyan-500/25 transition-all flex items-center justify-center gap-2 group"
                    >
                        <span>Masuk ke Dashboard Utama</span>
                        <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                    <a
                        href="#fitur"
                        class="w-full sm:w-auto px-5 py-3.5 rounded-2xl bg-slate-900/90 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold text-sm transition-all flex items-center justify-center gap-2"
                    >
                        <span>Jelajahi Fitur Utama</span>
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-gradient-to-r from-cyan-500 via-blue-600 to-indigo-600 hover:opacity-95 text-white font-bold text-sm shadow-xl shadow-cyan-500/25 transition-all flex items-center justify-center gap-2 group"
                    >
                        <span>Masuk ke Panel Kendali</span>
                        <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                    <a
                        href="#fitur"
                        class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-slate-900/90 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold text-sm transition-all flex items-center justify-center gap-2"
                    >
                        <span>Eksplorasi Modul Sistem</span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </a>
                @endauth
            </div>

            <!-- Glassmorphic Dashboard Preview Mockup Card -->
            <div class="relative max-w-4xl mx-auto rounded-3xl p-1 bg-gradient-to-b from-slate-700/50 via-slate-800/20 to-transparent shadow-2xl">
                <div class="rounded-[22px] bg-slate-900/90 backdrop-blur-xl border border-slate-800/80 p-5 sm:p-7 text-left overflow-hidden">
                    <!-- Mockup Topbar -->
                    <div class="flex items-center justify-between pb-5 mb-6 border-b border-slate-800/80">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-rose-500/80"></div>
                            <div class="w-3 h-3 rounded-full bg-amber-500/80"></div>
                            <div class="w-3 h-3 rounded-full bg-emerald-500/80"></div>
                            <span class="text-xs font-mono text-slate-400 ml-2 hidden sm:inline">
                                {{ $branding->app_name ?? 'Admin Panel' }} &bull; Dashboard Kendali
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                                Cloudflare R2 / Storage Aktif
                            </span>
                            @auth
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    {{ auth()->user()->name }}
                                </span>
                            @endauth
                        </div>
                    </div>

                    <!-- Mockup 4 Real-time Stat Counters -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 mb-6">
                        <!-- Stat 1: Media Library -->
                        <div class="p-4 rounded-2xl bg-slate-800/50 border border-slate-700/50">
                            <span class="text-[11px] font-medium text-slate-400 block">Total Berkas Media</span>
                            <div class="text-xl sm:text-2xl font-black text-white mt-1">
                                {{ number_format($stats['media_count'] ?? 0) }}
                            </div>
                            <span class="text-[10px] font-semibold text-cyan-400 mt-1 block">
                                Gambar, Video, Dokumen
                            </span>
                        </div>

                        <!-- Stat 2: Published Articles -->
                        <div class="p-4 rounded-2xl bg-slate-800/50 border border-slate-700/50">
                            <span class="text-[11px] font-medium text-slate-400 block">Artikel Blog SEO</span>
                            <div class="text-xl sm:text-2xl font-black text-white mt-1">
                                {{ number_format($stats['articles_count'] ?? 0) }}
                            </div>
                            <span class="text-[10px] font-semibold text-purple-400 mt-1 block">
                                Terpublikasi & Terindeks
                            </span>
                        </div>

                        <!-- Stat 3: Users & Security -->
                        <div class="p-4 rounded-2xl bg-slate-800/50 border border-slate-700/50">
                            <span class="text-[11px] font-medium text-slate-400 block">Pengguna & Peran</span>
                            <div class="text-xl sm:text-2xl font-black text-white mt-1">
                                {{ number_format($stats['users_count'] ?? 1) }}
                            </div>
                            <span class="text-[10px] font-semibold text-emerald-400 mt-1 block">
                                Spatie RBAC & 2FA
                            </span>
                        </div>

                        <!-- Stat 4: Leads & Inquiries -->
                        <div class="p-4 rounded-2xl bg-slate-800/50 border border-slate-700/50">
                            <span class="text-[11px] font-medium text-slate-400 block">Pesan / Leads</span>
                            <div class="text-xl sm:text-2xl font-black text-white mt-1">
                                {{ number_format($stats['leads_count'] ?? 0) }}
                            </div>
                            <span class="text-[10px] font-semibold text-amber-400 mt-1 block">
                                Prospek Pelanggan
                            </span>
                        </div>
                    </div>

                    <!-- Mini Visual Features Bar inside Mockup -->
                    <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 text-slate-300">
                            <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span class="font-semibold text-slate-200">White Label Branding</span>
                            <span class="text-slate-500">&bull; Identitas disesuaikan secara instan dari panel admin</span>
                        </div>
                        <a
                            href="{{ route('login') }}"
                            class="text-xs font-bold text-cyan-400 hover:text-cyan-300 flex items-center gap-1 transition-colors"
                        >
                            <span>Eksplorasi Panel</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Feature Modules Section -->
        <section id="fitur" class="py-16 sm:py-20 border-t border-slate-900 bg-slate-900/30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Section Header -->
                <div class="text-center max-w-2xl mx-auto mb-14">
                    <span class="text-xs font-bold text-cyan-400 tracking-wider uppercase mb-2 block">
                        Modul & Arsitektur Sistem
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                        Fitur Lengkap Sesuai Spesifikasi Panel Admin
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2 leading-relaxed">
                        Dirancang modular untuk kebutuhan berbagai project klien dengan standar keamanan tinggi dan kemudahan operasional.
                    </p>
                </div>

                <!-- 6 Major Admin Modules Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    <!-- Module 1: Pengaturan Web & White Label -->
                    <div class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-cyan-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Pengaturan Web & SEO</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Konfigurasi lengkap identitas website publik, Google Search Console, OpenGraph image, link media sosial, serta mode pemeliharaan website.
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-cyan-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-cyan-500/10">SEO Schema</span>
                            <span class="px-2 py-0.5 rounded-md bg-cyan-500/10">Social Links</span>
                            <span class="px-2 py-0.5 rounded-md bg-cyan-500/10">Maintenance Mode</span>
                        </div>
                    </div>

                    <!-- Module 2: Media Library Multi-Type -->
                    <div id="media-spec" class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-purple-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Media Library Multi-Kategori</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Unggah berkas terkelola dengan batas ukuran presisi: Gambar 10MB (auto WebP), Video 100MB, dan Dokumen 10MB dengan target storage Cloudflare R2.
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-purple-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-purple-500/10">Gambar (10MB)</span>
                            <span class="px-2 py-0.5 rounded-md bg-purple-500/10">Video (100MB)</span>
                            <span class="px-2 py-0.5 rounded-md bg-purple-500/10">Dokumen (10MB)</span>
                        </div>
                    </div>

                    <!-- Module 3: Keamanan & Role Permission -->
                    <div id="keamanan" class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-emerald-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Keamanan Berlapis & RBAC</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Spatie Role & Permission dengan visual Access Matrix, autentikasi 2FA, passkeys biometrik WebAuthn, dan pencatatan audit aktivitas (Audit Trail).
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-emerald-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10">Spatie RBAC</span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10">2FA & Passkey</span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10">Activity Log</span>
                        </div>
                    </div>

                    <!-- Module 4: Branding Admin Panel (White Label) -->
                    <div class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-blue-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Admin Panel Branding</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Konfigurasi White Label lengkap untuk nama aplikasi, logo terang & gelap, palet warna primer/aksen, favicon, serta kustomisasi halaman login.
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-blue-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-blue-500/10">White Label</span>
                            <span class="px-2 py-0.5 rounded-md bg-blue-500/10">Dynamic Colors</span>
                            <span class="px-2 py-0.5 rounded-md bg-blue-500/10">Auth Branding</span>
                        </div>
                    </div>

                    <!-- Module 5: Manajemen Konten & Menu -->
                    <div class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-pink-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-pink-500/10 text-pink-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Artikel, Kategori & Menu</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Pengelolaan publikasi blog artikel dengan Rich Editor TipTap, taksonomi kategori hierarki, dan manajemen susunan menu pohon dinamis.
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-pink-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-pink-500/10">TipTap WYSIWYG</span>
                            <span class="px-2 py-0.5 rounded-md bg-pink-500/10">Hierarchical Categories</span>
                            <span class="px-2 py-0.5 rounded-md bg-pink-500/10">Tree Menus</span>
                        </div>
                    </div>

                    <!-- Module 6: Pengaturan Sistem & Lokalisasi -->
                    <div class="p-6 rounded-3xl bg-slate-900/70 border border-slate-800/80 hover:border-amber-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-400 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white mb-2">Sistem & Lokalisasi Terpadu</h3>
                        <p class="text-xs text-slate-400 leading-relaxed mb-4">
                            Pengaturan regional zona waktu (Asia/Jakarta), format mata uang (IDR), format tanggal & jam, serta kuota penyimpanan disk dengan storage warning.
                        </p>
                        <div class="flex flex-wrap gap-1.5 text-[10px] text-amber-300 font-medium">
                            <span class="px-2 py-0.5 rounded-md bg-amber-500/10">WIB / IDR Currency</span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-500/10">Storage Limits</span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-500/10">Automated Backups</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Organization & Contact Section (Drawn from WebSettings) -->
        <section id="kontak" class="py-14 sm:py-16 border-t border-slate-900 bg-slate-950">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900/90 to-slate-850 border border-slate-800 shadow-xl flex flex-col lg:flex-row items-center justify-between gap-8">
                    <!-- Contact Info -->
                    <div class="max-w-xl text-center lg:text-left">
                        <span class="text-xs font-bold text-cyan-400 uppercase tracking-wider block mb-1">
                            {{ $website->organization_name ?: 'Informasi Kontak & Organisasi' }}
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-white">
                            Siap Membangun Sistem Terpercaya?
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-400 mt-2 leading-relaxed">
                            {{ $website->office_address ?: 'Platform web dan dashboard siap pakai untuk percepatan transformasi digital bisnis Anda.' }}
                        </p>

                        <!-- Contact Badges -->
                        <div class="mt-4 flex flex-wrap items-center justify-center lg:justify-start gap-3 text-xs text-slate-300">
                            @if ($website->contact_email)
                                <a href="mailto:{{ $website->contact_email }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 text-slate-200 border border-slate-700/60 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span>{{ $website->contact_email }}</span>
                                </a>
                            @endif
                            @if ($website->contact_phone)
                                <a href="tel:{{ $website->contact_phone }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 text-slate-200 border border-slate-700/60 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    <span>{{ $website->contact_phone }}</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- WhatsApp CTA & Social Links -->
                    <div class="flex flex-col sm:flex-row lg:flex-col items-center lg:items-end gap-3.5 shrink-0">
                        @if ($website->social_whatsapp)
                            <a
                                href="{{ str_starts_with($website->social_whatsapp, 'http') ? $website->social_whatsapp : 'https://wa.me/' . preg_replace('/[^0-9]/', '', $website->social_whatsapp) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-5 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-lg shadow-emerald-500/25 transition-all flex items-center gap-2"
                            >
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.698c.969.585 1.961.947 2.796.947 3.179 0 5.765-2.587 5.765-5.767.001-3.182-2.583-5.768-5.765-5.768zm0-1.833c4.195 0 7.6 3.405 7.6 7.6 0 4.195-3.405 7.6-7.6 7.6-1.127 0-2.2-.249-3.167-.698l-4.545 1.191 1.218-4.437c-.524-1.026-.806-2.179-.806-3.356 0-4.195 3.405-7.6 7.6-7.6z"/>
                                </svg>
                                <span>Hubungi via WhatsApp</span>
                            </a>
                        @endif

                        <!-- Social Media Icons List -->
                        <div class="flex items-center gap-2 pt-1">
                            @if ($website->social_instagram)
                                <a href="{{ $website->social_instagram }}" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition-colors" title="Instagram">
                                    <span class="sr-only">Instagram</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                </a>
                            @endif
                            @if ($website->social_facebook)
                                <a href="{{ $website->social_facebook }}" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition-colors" title="Facebook">
                                    <span class="sr-only">Facebook</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M9 8H6v4h3v12h5V12h3.642L18 8h-4V6.333C14 5.374 14.5 5 15.688 5H18V0h-3.808C10.598 0 9 1.582 9 4.615V8z"/></svg>
                                </a>
                            @endif
                            @if ($website->social_youtube)
                                <a href="{{ $website->social_youtube }}" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition-colors" title="YouTube">
                                    <span class="sr-only">YouTube</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                </a>
                            @endif
                            @if ($website->social_linkedin)
                                <a href="{{ $website->social_linkedin }}" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition-colors" title="LinkedIn">
                                    <span class="sr-only">LinkedIn</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                                </a>
                            @endif
                            @if ($website->social_x)
                                <a href="{{ $website->social_x }}" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition-colors" title="X (Twitter)">
                                    <span class="sr-only">X (Twitter)</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="relative z-20 border-t border-slate-900 bg-slate-950/95 py-6 shrink-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <!-- Copyright Dynamic -->
            <p class="text-center sm:text-left">
                {{ $website->copyright_text ?: ($branding->copyright_text ?: '© ' . date('Y') . ' ' . ($website->site_name ?: 'Tech Journey Mad People') . '. Hak Cipta Dilindungi.') }}
            </p>

            <!-- Vendor White Label Attribution -->
            <p class="flex items-center gap-1.5 text-center sm:text-right">
                <span>Dibangun dengan standar enterprise oleh</span>
                @if (!empty($branding->vendor_url))
                    <a
                        href="{{ $branding->vendor_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-bold text-cyan-400 hover:underline"
                    >
                        {{ $branding->vendor_name ?: 'Tech Journey Mad People' }}
                    </a>
                @else
                    <span class="font-bold text-slate-300">
                        {{ $branding->vendor_name ?: 'Tech Journey Mad People' }}
                    </span>
                @endif
            </p>
        </div>
    </footer>
</body>
</html>

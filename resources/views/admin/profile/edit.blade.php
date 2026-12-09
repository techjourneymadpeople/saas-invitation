<x-layouts.admin title="Edit Profil Saya">
    <div x-data="{
        activeTab: '{{ session('tab', 'general') }}',
        switchTab(tab) {
            this.activeTab = tab;
        }
    }">
        <!-- Page Header -->
        <x-page-header
            title="Edit Profil Saya"
            description="Kelola informasi pribadi, foto avatar, kontak, preferensi biodata, dan keamanan akun Anda."
        >
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-cyan-100 dark:bg-cyan-950/50 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#00B7FF] mr-1.5 animate-pulse"></span>
                        Akun Terverifikasi
                    </span>
                </div>
            </x-slot:actions>
        </x-page-header>

        <!-- Notification Alerts -->
        @if (session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 flex items-center gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold">Berhasil!</p>
                    <p class="text-xs">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 flex items-start gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-bold">Terjadi kesalahan pada formulir:</p>
                    <ul class="text-xs list-disc list-inside mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Main Layout: Sidebar & Content -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Sidebar Card: Profile Summary -->
            <div class="lg:col-span-4 space-y-6">
                <x-card class="text-center overflow-hidden relative">
                    <!-- Top Gradient Decoration -->
                    <div class="h-24 bg-gradient-to-r from-[#00B7FF]/20 via-[#FF8383]/20 to-purple-500/20 -mx-5 -mt-5 mb-0 border-b border-slate-100 dark:border-slate-800 flex items-center justify-end p-3">
                        @if ($user->roles->count() > 0)
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/90 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 shadow-xs backdrop-blur-xs border border-white/20">
                                {{ $user->roles->pluck('name')->join(', ') }}
                            </span>
                        @endif
                    </div>

                    <!-- Avatar with Ring -->
                    <div class="relative -mt-12 mb-3 inline-block">
                        <x-avatar
                            :name="$user->name"
                            :src="$user->avatar_url"
                            size="xl"
                            dot="true"
                            status="online"
                            class="ring-4 ring-white dark:ring-slate-900 shadow-lg"
                        />
                    </div>

                    <!-- User Name & Title -->
                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                        {{ $user->name_with_title ?: $user->name }}
                    </h3>

                    @if ($user->nickname)
                        <p class="text-xs font-semibold text-cyan-600 dark:text-cyan-400 mt-0.5">
                            "{{ $user->nickname }}"
                        </p>
                    @endif

                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        {{ $user->email }}
                    </p>

                    @if ($user->occupation)
                        <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs text-slate-700 dark:text-slate-300 font-medium">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>{{ $user->occupation }}</span>
                        </div>
                    @endif

                    @if ($user->bio)
                        <p class="text-xs text-slate-600 dark:text-slate-400 italic mt-3 px-2 line-clamp-3">
                            "{{ $user->bio }}"
                        </p>
                    @endif

                    <!-- User Details Breakdown -->
                    <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 text-left space-y-2.5 text-xs text-slate-600 dark:text-slate-400">
                        @if ($user->phone)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    WhatsApp
                                </span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $user->phone }}</span>
                            </div>
                        @endif

                        @if ($user->birth_place || $user->birth_date)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    Kelahiran
                                </span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $user->birth_place ?: '-' }}, {{ $user->birth_date ? $user->birth_date->format('d M Y') : '-' }}
                                </span>
                            </div>
                        @endif

                        @if ($user->hobby)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Hobi
                                </span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $user->hobby }}</span>
                            </div>
                        @endif

                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Bergabung
                            </span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $user->created_at->format('d M Y') }}</span>
                        </div>
                    </div>

                    <!-- Social Icons Strip -->
                    @php
                        $hasSocials = $user->social_tiktok || $user->social_youtube || $user->social_facebook || $user->social_instagram || $user->social_twitter || $user->social_linkedin || $user->social_website;
                    @endphp
                    @if ($hasSocials)
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-center gap-2 flex-wrap">
                            @if ($user->social_website)
                                <a href="{{ $user->social_website }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition-colors" title="Website Pribadi">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_instagram)
                                <a href="{{ $user->social_instagram }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-pink-50 hover:bg-pink-100 dark:bg-pink-950/40 text-pink-600 dark:text-pink-400 transition-colors" title="Instagram">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_tiktok)
                                <a href="{{ $user->social_tiktok }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-900 dark:text-white transition-colors" title="TikTok">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.04-.1z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_youtube)
                                <a href="{{ $user->social_youtube }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-red-50 hover:bg-red-100 dark:bg-red-950/40 text-red-600 dark:text-red-400 transition-colors" title="YouTube">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_facebook)
                                <a href="{{ $user->social_facebook }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 transition-colors" title="Facebook">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_twitter)
                                <a href="{{ $user->social_twitter }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 transition-colors" title="X / Twitter">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                    </svg>
                                </a>
                            @endif
                            @if ($user->social_linkedin)
                                <a href="{{ $user->social_linkedin }}" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 transition-colors" title="LinkedIn">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    @endif
                </x-card>
            </div>

            <!-- Right Content Area: Tabs & Edit Forms -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Tab Buttons -->
                <div class="flex items-center p-1.5 bg-slate-100 dark:bg-slate-800/80 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs max-w-md">
                    <button
                        type="button"
                        @click="switchTab('general')"
                        :class="activeTab === 'general' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="flex-1 py-2.5 px-4 rounded-xl text-xs transition-all flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Data Profil</span>
                    </button>

                    <button
                        type="button"
                        @click="switchTab('security')"
                        :class="activeTab === 'security' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                        class="flex-1 py-2.5 px-4 rounded-xl text-xs transition-all flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4 text-[#FF8383]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Keamanan & Password</span>
                    </button>
                </div>

                <!-- TAB 1: DATA PROFIL (Edit User, Foto, Nama, Kontak, Bio, Lahir, Pekerjaan/Hobi, Alamat, Medsos) -->
                <div x-show="activeTab === 'general'" x-transition class="space-y-6">
                    <form action="{{ route('admin.profile.update') }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <!-- Section 1.2: Foto Profil (Media Picker) -->
                        <x-card title="1. Foto Profil" subtitle="Pilih foto profil dari galeri Media Library atau unggah foto baru. Format WebP otomatis diterapkan.">
                            <div class="max-w-xl">
                                <x-media-picker
                                    name="avatar_url"
                                    label="Unggah / Pilih Foto Profil"
                                    :value="old('avatar_url', $user->avatar_url)"
                                    buttonText="Pilih Foto Profil dari Media Library"
                                    helper="Maksimal ukuran 10MB. Foto profil akan tampil pada sudut navigasi atas dan identitas akun Anda."
                                />
                            </div>
                        </x-card>

                        <!-- Section 1.1 & 1.3: Data Identitas & Nama -->
                        <x-card title="2. Informasi Akun & Nama" subtitle="Nama lengkap, nama panggilan, nama bergelar, serta alamat email utama Anda.">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Nama Lengkap -->
                                <div>
                                    <x-input
                                        name="name"
                                        label="Nama Lengkap"
                                        :value="old('name', $user->name)"
                                        placeholder="Contoh: Muhammad Al-Fatih"
                                        required
                                    />
                                </div>

                                <!-- Email -->
                                <div>
                                    <x-input
                                        type="email"
                                        name="email"
                                        label="Alamat Email Akun"
                                        :value="old('email', $user->email)"
                                        placeholder="Contoh: user@example.com"
                                        required
                                    />
                                </div>

                                <!-- Nama Panggilan -->
                                <div>
                                    <x-input
                                        name="nickname"
                                        label="Nama Panggilan"
                                        :value="old('nickname', $user->nickname)"
                                        placeholder="Contoh: Fatih"
                                        helper="Nama sapaan akrab atau panggilan singkat."
                                    />
                                </div>

                                <!-- Nama dengan Gelar -->
                                <div>
                                    <x-input
                                        name="name_with_title"
                                        label="Nama dengan Gelar"
                                        :value="old('name_with_title', $user->name_with_title)"
                                        placeholder="Contoh: Dr. H. Muhammad Al-Fatih, M.Kom."
                                        helper="Gelar akademis atau kehormatan lengkap."
                                    />
                                </div>
                            </div>
                        </x-card>

                        <!-- Section 1.4 & 1.8: Kontak & Alamat -->
                        <x-card title="3. Kontak & Alamat Tempat Tinggal" subtitle="Nomor telepon/WhatsApp aktif serta lokasi alamat domisili tempat tinggal Anda.">
                            <div class="space-y-4">
                                <div class="max-w-md">
                                    <x-input
                                        name="phone"
                                        label="Kontak Telepon / WhatsApp"
                                        :value="old('phone', $user->phone)"
                                        placeholder="Contoh: 081234567890 atau +6281234567890"
                                        helper="Dianjurkan menggunakan nomor WhatsApp aktif agar mudah dihubungi."
                                    />
                                </div>

                                <!-- Alamat Tempat Tinggal -->
                                <div>
                                    <label for="address" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                        Alamat Tempat Tinggal
                                    </label>
                                    <textarea
                                        id="address"
                                        name="address"
                                        rows="3"
                                        placeholder="Contoh: Jl. Ahmad Yani No. 45, RT 02 / RW 05, Kelurahan Sukajadi, Kota Bandung, Jawa Barat"
                                        class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm p-3.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                                    >{{ old('address', $user->address) }}</textarea>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Alamat lengkap domisili saat ini.</p>
                                </div>
                            </div>
                        </x-card>

                        <!-- Section 1.5, 1.6 & 1.7: Biodata Pribadi -->
                        <x-card title="4. Biodata Pribadi, Pekerjaan & Hobi" subtitle="Informasi seputar tempat dan tanggal lahir, profesi pekerjaan, hobi, serta biografi singkat.">
                            <div class="space-y-4">
                                <!-- BIO -->
                                <div>
                                    <label for="bio" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                        BIO / Profil Singkat
                                    </label>
                                    <textarea
                                        id="bio"
                                        name="bio"
                                        rows="3"
                                        placeholder="Tuliskan biografi singkat, minat, deskripsi diri, atau motto hidup Anda..."
                                        class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm p-3.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                                    >{{ old('bio', $user->bio) }}</textarea>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Biografi singkat yang akan ditampilkan pada kartu profil.</p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- Tempat Lahir -->
                                    <div>
                                        <x-input
                                            name="birth_place"
                                            label="Tempat Lahir"
                                            :value="old('birth_place', $user->birth_place)"
                                            placeholder="Contoh: Jakarta"
                                        />
                                    </div>

                                    <!-- Tanggal Lahir -->
                                    <div>
                                        <x-input
                                            type="date"
                                            name="birth_date"
                                            label="Tanggal Lahir"
                                            :value="old('birth_date', $user->birth_date ? $user->birth_date->format('Y-m-d') : null)"
                                        />
                                    </div>

                                    <!-- Pekerjaan -->
                                    <div>
                                        <x-input
                                            name="occupation"
                                            label="Pekerjaan / Profesi"
                                            :value="old('occupation', $user->occupation)"
                                            placeholder="Contoh: Software Engineer, Dosen, Pegawai Negeri"
                                        />
                                    </div>

                                    <!-- Hobi -->
                                    <div>
                                        <x-input
                                            name="hobby"
                                            label="Hobi / Kegemaran"
                                            :value="old('hobby', $user->hobby)"
                                            placeholder="Contoh: Membaca, Fotografi, Bersepeda, Coding"
                                        />
                                    </div>
                                </div>
                            </div>
                        </x-card>

                        <!-- Section 1.9: Tautan Media Sosial -->
                        <x-card title="5. Tautan Media Sosial" subtitle="Tautkan akun sosial media dan halaman website resmi atau portofolio Anda.">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Instagram -->
                                <div>
                                    <x-input
                                        name="social_instagram"
                                        label="Instagram"
                                        :value="old('social_instagram', $user->social_instagram)"
                                        placeholder="https://instagram.com/username"
                                    />
                                </div>

                                <!-- TikTok -->
                                <div>
                                    <x-input
                                        name="social_tiktok"
                                        label="TikTok"
                                        :value="old('social_tiktok', $user->social_tiktok)"
                                        placeholder="https://tiktok.com/@username"
                                    />
                                </div>

                                <!-- YouTube -->
                                <div>
                                    <x-input
                                        name="social_youtube"
                                        label="YouTube"
                                        :value="old('social_youtube', $user->social_youtube)"
                                        placeholder="https://youtube.com/@channel"
                                    />
                                </div>

                                <!-- Facebook -->
                                <div>
                                    <x-input
                                        name="social_facebook"
                                        label="Facebook"
                                        :value="old('social_facebook', $user->social_facebook)"
                                        placeholder="https://facebook.com/username"
                                    />
                                </div>

                                <!-- Twitter / X -->
                                <div>
                                    <x-input
                                        name="social_twitter"
                                        label="Twitter / X"
                                        :value="old('social_twitter', $user->social_twitter)"
                                        placeholder="https://x.com/username"
                                    />
                                </div>

                                <!-- LinkedIn -->
                                <div>
                                    <x-input
                                        name="social_linkedin"
                                        label="LinkedIn"
                                        :value="old('social_linkedin', $user->social_linkedin)"
                                        placeholder="https://linkedin.com/in/username"
                                    />
                                </div>

                                <!-- Website Pribadi -->
                                <div class="md:col-span-2">
                                    <x-input
                                        name="social_website"
                                        label="Website / Blog Pribadi"
                                        :value="old('social_website', $user->social_website)"
                                        placeholder="https://madtech.my.id atau https://namaweb.com"
                                    />
                                </div>
                            </div>
                        </x-card>

                        <!-- Submit Button -->
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <x-button type="submit" variant="primary" size="md" class="shadow-md shadow-[#00B7FF]/20">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Simpan Perubahan Profil
                            </x-button>
                        </div>
                    </form>
                </div>

                <!-- TAB 2: KEAMANAN & PASSWORD -->
                <div x-show="activeTab === 'security'" x-cloak x-transition class="space-y-6">
                    <form action="{{ route('admin.profile.password.update') }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <x-card title="Ganti Kata Sandi" subtitle="Perbarui kata sandi akun Anda secara berkala dengan kata sandi yang aman dan unik.">
                            <div class="max-w-md space-y-4">
                                <!-- Kata Sandi Saat Ini -->
                                <div>
                                    <x-input
                                        type="password"
                                        name="current_password"
                                        label="Kata Sandi Saat Ini"
                                        placeholder="Masukkan kata sandi lama Anda"
                                        required
                                    />
                                </div>

                                <!-- Kata Sandi Baru -->
                                <div>
                                    <x-input
                                        type="password"
                                        name="password"
                                        label="Kata Sandi Baru"
                                        placeholder="Minimal 8 karakter unik"
                                        required
                                    />
                                </div>

                                <!-- Konfirmasi Kata Sandi Baru -->
                                <div>
                                    <x-input
                                        type="password"
                                        name="password_confirmation"
                                        label="Konfirmasi Kata Sandi Baru"
                                        placeholder="Ulangi kata sandi baru"
                                        required
                                    />
                                </div>

                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 text-xs text-slate-600 dark:text-slate-400 space-y-1">
                                    <p class="font-semibold text-slate-800 dark:text-slate-200">Tips Kata Sandi yang Kuat:</p>
                                    <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                                        <li>Gunakan kombinasi minimal 8 karakter.</li>
                                        <li>Kombinasikan huruf besar, huruf kecil, angka, dan simbol khusus (@, #, $, dll).</li>
                                        <li>Hindari penggunaan nama lengkap atau tanggal lahir pada kata sandi.</li>
                                    </ul>
                                </div>
                            </div>

                            <x-slot:footer>
                                <div class="flex items-center justify-end w-full">
                                    <x-button type="submit" variant="primary" size="md" class="shadow-md shadow-[#00B7FF]/20">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        Perbarui Kata Sandi
                                    </x-button>
                                </div>
                            </x-slot:footer>
                        </x-card>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>

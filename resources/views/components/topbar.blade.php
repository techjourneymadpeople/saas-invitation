<header class="h-16 sticky top-0 z-30 bg-white/85 dark:bg-slate-900/85 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4">
    <!-- Left: Mobile Toggle & Quick Search -->
    <div class="flex items-center gap-3 grow">
        <button
            type="button"
            @click="sidebarOpen = !sidebarOpen"
            class="p-2 rounded-xl text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 lg:hidden focus:outline-none"
            aria-label="Toggle Navigation"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <div class="relative w-full max-w-xs sm:max-w-sm hidden sm:block">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <input
                type="text"
                placeholder="Cari fitur, menu, data... (Ctrl+K)"
                class="w-full pl-9 pr-3.5 py-2 text-xs rounded-xl bg-slate-100/80 dark:bg-slate-800 border-none text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-[#00B7FF]/30 focus:outline-none transition-all"
            />
        </div>
    </div>

    <!-- Right: Actions & User Dropdown -->
    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
        <!-- Brand / Vendor Link -->
        @php
            $vendorName = !empty($branding->vendor_name) ? $branding->vendor_name : ($website->organization_name ?: 'Tech Journey Mad People');
            $vendorUrl = !empty($branding->vendor_url) ? $branding->vendor_url : ($website->site_url ?: 'https://madtech.my.id');
        @endphp
        <a
            href="{{ $vendorUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition-all duration-150 shadow-xs"
        >
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            {{ $vendorName }}
        </a>

        <!-- Notifications Dropdown -->
        <x-notification-dropdown />

        <!-- User Profile Dropdown -->
        <x-dropdown align="right" width="56">
            <x-slot:trigger>
                <button
                    type="button"
                    class="flex items-center gap-2 p-1 rounded-full hover:ring-2 hover:ring-[#00B7FF]/30 transition-all focus:outline-none"
                >
                    <x-avatar
                        :name="auth()->user()->name ?? 'Administrator'"
                        :src="auth()->user()->avatar_url ?? null"
                        size="sm"
                    />
                    <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </x-slot:trigger>

            <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                <p class="text-xs text-slate-400">Masuk sebagai:</p>
                <p class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">
                    {{ auth()->user()->name ?? 'Administrator' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    {{ auth()->user()->email ?? 'admin@example.com' }}
                </p>
            </div>

            <x-dropdown-item href="{{ route('admin.profile.edit') }}">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </x-slot:icon>
                Edit Profil Saya
            </x-dropdown-item>

            <x-dropdown-item href="{{ route('admin.dashboard') }}">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </x-slot:icon>
                Dashboard
            </x-dropdown-item>

            <div class="border-t border-slate-100 dark:border-slate-800 my-1"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-2 px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </x-dropdown>
    </div>
</header>

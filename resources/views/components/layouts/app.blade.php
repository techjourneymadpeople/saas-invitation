@props([
    'title' => 'Dashboard Pelanggan',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <x-head-meta :title="$title" />
</head>
<body class="h-full antialiased text-slate-800 bg-slate-50 selection:bg-[#00B7FF]/20 selection:text-[#00B7FF]">
    <div
        x-data="{
            sidebarOpen: false,
        }"
        class="min-h-screen flex"
    >
        <!-- Mobile Sidebar Overlay Backdrop -->
        <div
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 lg:hidden"
            x-cloak
        ></div>

        <!-- Sidebar Tenant -->
        <aside
            class="fixed inset-y-0 left-0 z-40 w-72 bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-800 flex flex-col transition-all duration-300 ease-in-out lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0 lg:w-72' : '-translate-x-full lg:w-20'"
        >
            <div
                class="h-16 flex items-center border-b border-slate-100 dark:border-slate-800 shrink-0 transition-all duration-300"
                :class="sidebarOpen ? 'px-6 justify-between' : 'px-6 justify-between lg:px-3 lg:justify-center'"
            >
                <a href="{{ route('app.dashboard') }}" class="flex items-center gap-3 min-w-0">
                    @php
                        $sideLogoLight = !empty($branding->logo_light) ? $branding->logo_light : (!empty($website->site_logo) ? $website->site_logo : asset('logo.svg'));
                        $sideAppName = !empty($branding->app_name) ? $branding->app_name : config('app.name', 'Undangan Digital');
                    @endphp
                    <div class="w-10 h-10 rounded-xl p-0.5 shadow-md flex items-center justify-center shrink-0 bg-gradient-to-tr from-cyan-500 to-rose-400">
                        <div class="w-full h-full bg-white dark:bg-slate-900 rounded-[10px] flex items-center justify-center p-1.5 overflow-hidden">
                            <img src="{{ $sideLogoLight }}" alt="{{ $sideAppName }}" class="w-full h-full object-contain">
                        </div>
                    </div>
                    <div class="min-w-0" :class="sidebarOpen ? 'block' : 'lg:hidden'">
                        <span class="text-base font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-cyan-500 to-rose-400 block leading-tight truncate">
                            {{ $sideAppName }}
                        </span>
                        <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase block truncate">
                            Panel Pelanggan
                        </span>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 lg:hidden focus:outline-none"
                    aria-label="Tutup Menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <nav
                class="grow overflow-y-auto py-5 space-y-1 transition-all duration-300"
                :class="sidebarOpen ? 'px-4' : 'px-4 lg:px-2.5'"
            >
                <p
                    class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2"
                    :class="sidebarOpen ? 'block' : 'lg:hidden'"
                >
                    Workspace
                </p>
                <div
                    x-data="{
                        hoverOpen: false,
                        popTop: 0,
                        popLeft: 0,
                        openHover() {
                            if (this.sidebarOpen || window.innerWidth < 1024) return;
                            const rect = this.$refs.trigger.getBoundingClientRect();
                            this.popTop = rect.top + (rect.height / 2);
                            this.popLeft = rect.right + 12;
                            this.hoverOpen = true;
                        }
                    }"
                    @mouseenter="openHover()"
                    @mouseleave="hoverOpen = false"
                    class="relative group"
                >
                    <a
                        x-ref="trigger"
                        href="{{ route('app.dashboard') }}"
                        class="flex items-center py-2.5 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('app.dashboard') ? 'bg-[#00B7FF]/10 text-[#00B7FF]' : 'text-slate-600 hover:bg-slate-100' }}"
                        :class="sidebarOpen ? 'gap-3 px-3' : 'gap-3 px-3 lg:justify-center lg:px-0 lg:h-11'"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span :class="sidebarOpen ? 'inline' : 'lg:hidden'">Dashboard</span>
                    </a>
                    <template x-teleport="body">
                        <div
                            x-show="hoverOpen && !sidebarOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-x-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-x-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            x-cloak
                            :style="`top: ${popTop}px; left: ${popLeft}px;`"
                            class="hidden lg:flex pointer-events-none fixed -translate-y-1/2 z-[100] items-center px-3.5 py-2 rounded-2xl whitespace-nowrap bg-white/80 dark:bg-slate-900/85 backdrop-blur-xl border border-white/70 dark:border-slate-700/70 shadow-xl shadow-sky-500/15 ring-1 ring-slate-900/5 text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            <span>Dashboard</span>
                        </div>
                    </template>
                </div>
                <div
                    x-data="{
                        hoverOpen: false,
                        popTop: 0,
                        popLeft: 0,
                        openHover() {
                            if (this.sidebarOpen || window.innerWidth < 1024) return;
                            const rect = this.$refs.trigger.getBoundingClientRect();
                            this.popTop = rect.top + (rect.height / 2);
                            this.popLeft = rect.right + 12;
                            this.hoverOpen = true;
                        }
                    }"
                    @mouseenter="openHover()"
                    @mouseleave="hoverOpen = false"
                    class="relative group"
                >
                    <a
                        x-ref="trigger"
                        href="{{ route('app.events.index') }}"
                        class="flex items-center py-2.5 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('app.events.*') ? 'bg-[#00B7FF]/10 text-[#00B7FF]' : 'text-slate-600 hover:bg-slate-100' }}"
                        :class="sidebarOpen ? 'gap-3 px-3' : 'gap-3 px-3 lg:justify-center lg:px-0 lg:h-11'"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span :class="sidebarOpen ? 'inline' : 'lg:hidden'">Acara &amp; Undangan</span>
                    </a>
                    <template x-teleport="body">
                        <div
                            x-show="hoverOpen && !sidebarOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-x-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-x-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            x-cloak
                            :style="`top: ${popTop}px; left: ${popLeft}px;`"
                            class="hidden lg:flex pointer-events-none fixed -translate-y-1/2 z-[100] items-center px-3.5 py-2 rounded-2xl whitespace-nowrap bg-white/80 dark:bg-slate-900/85 backdrop-blur-xl border border-white/70 dark:border-slate-700/70 shadow-xl shadow-sky-500/15 ring-1 ring-slate-900/5 text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            <span>Acara &amp; Undangan</span>
                        </div>
                    </template>
                </div>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <div
            class="flex-1 flex flex-col min-w-0 transition-all duration-300"
            :class="sidebarOpen ? 'lg:pl-72' : 'lg:pl-20'"
        >
            @if (!empty($isImpersonatingTenant) && isset($currentTenant))
                <div class="bg-amber-500 text-slate-950 px-4 sm:px-6 py-2 text-xs font-bold flex flex-wrap items-center justify-between gap-2 z-40">
                    <span>
                        Mode Staf Platform — Anda sedang mengelola workspace <span class="underline">{{ $currentTenant->name }}</span>
                    </span>
                    <form method="POST" action="{{ route('app.impersonation.stop') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition-colors">
                            Keluar Impersonasi
                        </button>
                    </form>
                </div>
            @endif

            <!-- Topbar -->
            <header class="h-16 sticky top-0 z-30 bg-white/85 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = !sidebarOpen"
                        class="p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-none"
                        aria-label="Toggle Navigation"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    @isset($currentTenant)
                        <div class="flex items-center gap-2 min-w-0">
                            <x-badge variant="info">{{ $currentTenant->type->label() }}</x-badge>
                            <span class="text-sm font-bold text-slate-800 truncate">{{ $currentTenant->name }}</span>
                        </div>
                    @endisset
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <!-- Pemilih Pindah Tenant -->
                    @if (isset($userTenants) && $userTenants->count() > 1)
                        <x-dropdown align="right" width="64">
                            <x-slot:trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition-colors"
                                >
                                    <span class="truncate max-w-32">{{ $currentTenant?->name ?? 'Pilih Tenant' }}</span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                    </svg>
                                </button>
                            </x-slot:trigger>

                            <div class="px-3 py-2 border-b border-slate-100">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pindah Workspace</p>
                            </div>

                            @foreach ($userTenants as $tenantItem)
                                <form method="POST" action="{{ route('app.tenants.switch') }}">
                                    @csrf
                                    <input type="hidden" name="tenant_id" value="{{ $tenantItem->id }}">
                                    <button
                                        type="submit"
                                        class="w-full text-left px-3 py-2 text-xs flex items-center justify-between hover:bg-slate-50 transition-colors {{ $currentTenant && $currentTenant->id === $tenantItem->id ? 'font-bold text-[#00B7FF] bg-[#00B7FF]/5' : 'text-slate-700' }}"
                                    >
                                        <span class="truncate">{{ $tenantItem->name }}</span>
                                        <span class="text-[10px] text-slate-400 ml-2 shrink-0">{{ $tenantItem->type->label() }}</span>
                                    </button>
                                </form>
                            @endforeach
                        </x-dropdown>
                    @endif

                    <!-- User Dropdown -->
                    <x-dropdown align="right" width="56">
                        <x-slot:trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2 p-1 rounded-full hover:ring-2 hover:ring-[#00B7FF]/30 transition-all focus:outline-none"
                            >
                                <x-avatar
                                    :name="auth()->user()->name ?? 'Pengguna'"
                                    :src="auth()->user()->avatar_url ?? null"
                                    size="sm"
                                />
                            </button>
                        </x-slot:trigger>

                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-xs text-slate-400">Masuk sebagai:</p>
                            <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full text-left px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 font-medium transition-colors"
                            >
                                Keluar
                            </button>
                        </form>
                    </x-dropdown>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-toast />
    <x-confirm-modal />
</body>
</html>

@php
    $user = auth()->user();

    // Section ordering priority
    $sectionPriority = [
        'Menu Utama' => 1,
        'Billing & SaaS' => 2,
        'Manajemen Konten' => 3,
        'Pengguna dan Hak Akses' => 4,
        'Konfigurasi Sistem' => 5,
    ];

    // Fetch active root menus with active children, ordered (exclude public marketing menus)
    $menus = \App\Models\Menu::with('activeChildren')
        ->root()
        ->active()
        ->whereNotIn('section', ['marketing_header', 'marketing_footer'])
        ->ordered()
        ->get()
        ->filter(fn ($menu) => $menu->isAccessibleBy($user));

    // Group menus by section (defaults to 'Menu Utama') and sort sections by priority
    $sections = $menus->groupBy(fn ($item) => $item->section ?: 'Menu Utama')
        ->sortBy(fn ($items, $key) => $sectionPriority[$key] ?? 99);
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 w-72 bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-800 flex flex-col transition-all duration-300 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0 lg:w-72' : '-translate-x-full lg:w-20'"
>
    <!-- Brand Logo Area -->
    <div
        class="h-16 flex items-center border-b border-slate-100 dark:border-slate-800 shrink-0 transition-all duration-300"
        :class="sidebarOpen ? 'px-6 justify-between' : 'px-4 lg:justify-center justify-between'"
    >
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group min-w-0">
            @php
                $sideLogoLight = !empty($branding->logo_light) ? $branding->logo_light : (!empty($website->site_logo) ? $website->site_logo : asset('logo.svg'));
                $sideLogoDark = !empty($branding->logo_dark) ? $branding->logo_dark : $sideLogoLight;
                $sideAppName = !empty($branding->app_name) ? $branding->app_name : config('app.name', 'MAD PANEL');
                $sideTagline = !empty($branding->app_tagline) ? $branding->app_tagline : ($website->organization_name ?: 'Laravel 12 Admin');
            @endphp
            <div class="w-10 h-10 rounded-xl p-0.5 shadow-md flex items-center justify-center shrink-0 bg-gradient-to-tr from-cyan-500 to-rose-400">
                <div class="w-full h-full bg-white dark:bg-slate-900 rounded-[10px] flex items-center justify-center p-1.5 overflow-hidden">
                    <img src="{{ $sideLogoLight }}" alt="{{ $sideAppName }}" class="w-full h-full object-contain dark:hidden">
                    <img src="{{ $sideLogoDark }}" alt="{{ $sideAppName }}" class="w-full h-full object-contain hidden dark:block">
                </div>
            </div>
            <div class="min-w-0" :class="sidebarOpen ? 'block' : 'lg:hidden'">
                <span class="text-base font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-cyan-500 to-rose-400 block leading-tight truncate">
                    {{ $sideAppName }}
                </span>
                <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase block truncate" title="{{ $sideTagline }}">
                    {{ $sideTagline }}
                </span>
            </div>
        </a>

        <!-- Close button on mobile -->
        <button
            type="button"
            @click="sidebarOpen = false"
            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 lg:hidden focus:outline-none"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <div
        class="grow overflow-y-auto py-5 space-y-6 transition-all duration-300"
        :class="sidebarOpen ? 'px-4' : 'px-4 lg:px-3'"
    >
        @if ($sections->isNotEmpty())
            @foreach ($sections as $sectionName => $sectionMenus)
                <div>
                    <p
                        class="px-3 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2"
                        :class="sidebarOpen ? 'block' : 'lg:hidden'"
                    >
                        {{ $sectionName }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($sectionMenus as $menu)
                            @php
                                $accessibleChildren = $menu->activeChildren->filter(fn ($child) => $child->isAccessibleBy($user));
                                $hasChildren = $accessibleChildren->isNotEmpty();
                            @endphp

                            @if ($hasChildren)
                                <x-sidebar-item
                                    :title="$menu->title"
                                    :badge="$menu->badge"
                                    :submenu="true"
                                    :active="$menu->isActive()"
                                >
                                    @if ($menu->icon)
                                        <x-slot:icon>
                                            {!! $menu->icon !!}
                                        </x-slot:icon>
                                    @endif

                                    @foreach ($accessibleChildren as $child)
                                        <a
                                            href="{{ $child->getUrl() }}"
                                            target="{{ $child->target ?? '_self' }}"
                                            class="block px-3 py-1.5 rounded-lg text-xs transition-colors {{ $child->isActive() ? 'text-[#00B7FF] font-bold bg-[#00B7FF]/10' : 'text-slate-600 dark:text-slate-400 hover:text-[#00B7FF] hover:bg-slate-50 dark:hover:bg-slate-800' }}"
                                        >
                                            <div class="flex items-center justify-between">
                                                <span>{{ $child->title }}</span>
                                                @if ($child->badge)
                                                    <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-[#FF8383]/20 text-[#FF8383]">
                                                        {{ $child->badge }}
                                                    </span>
                                                @endif
                                            </div>
                                        </a>
                                    @endforeach
                                </x-sidebar-item>
                            @else
                                <x-sidebar-item
                                    :title="$menu->title"
                                    :href="$menu->getUrl()"
                                    :active="$menu->isActive()"
                                    :badge="$menu->badge"
                                    target="{{ $menu->target ?? '_self' }}"
                                >
                                    @if ($menu->icon)
                                        <x-slot:icon>
                                            {!! $menu->icon !!}
                                        </x-slot:icon>
                                    @endif
                                </x-sidebar-item>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        @else
            <!-- Fallback if database menus are empty -->
            <div>
                <p class="px-3 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">
                    Menu Utama
                </p>
                <div class="space-y-1">
                    <x-sidebar-item title="Dashboard" route="admin.dashboard">
                        <x-slot:icon>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </x-slot:icon>
                    </x-sidebar-item>
                </div>
            </div>
        @endif
    </div>

    <!-- Sidebar Bottom / User Badge -->
    <div
        class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 shrink-0"
    >
        <div class="flex items-center gap-3" :class="sidebarOpen ? '' : 'lg:justify-center'">
            <x-avatar :name="auth()->user()->name ?? 'Administrator'" size="sm" :dot="true" status="online" />
            <div class="grow min-w-0" :class="sidebarOpen ? 'block' : 'lg:hidden'">
                <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">
                    {{ auth()->user()->name ?? 'Administrator' }}
                </p>
                <p class="text-[11px] text-slate-400 truncate">
                    {{ auth()->user()->email ?? 'admin@example.com' }}
                </p>
            </div>
        </div>
    </div>
</aside>

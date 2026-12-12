@props([
    'title',
    'icon' => null,
    'route' => null,
    'href' => null,
    'active' => false,
    'badge' => null,
    'submenu' => false,
])

@php
    $url = $href ?? ($route ? route($route) : '#');
    $isActive = $active || ($route && request()->routeIs($route.'*'));
@endphp

@if ($submenu)
    <div
        x-data="{
            open: {{ $isActive ? 'true' : 'false' }},
            hoverOpen: false,
            popTop: 0,
            popLeft: 0,
            closeTimer: null,
            openHover() {
                if (this.sidebarOpen || window.innerWidth < 1024) return;
                clearTimeout(this.closeTimer);
                const rect = this.$refs.trigger.getBoundingClientRect();
                this.popTop = Math.max(12, Math.min(rect.top, window.innerHeight - 240));
                this.popLeft = rect.right + 12;
                this.hoverOpen = true;
            },
            scheduleClose() {
                this.closeTimer = setTimeout(() => { this.hoverOpen = false; }, 120);
            }
        }"
        @mouseenter="openHover()"
        @mouseleave="scheduleClose()"
        class="relative group space-y-1"
    >
        <button
            x-ref="trigger"
            type="button"
            @click="if (sidebarOpen || window.innerWidth < 1024) { open = !open }"
            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ $isActive ? 'text-[#00B7FF] bg-[#00B7FF]/10 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}"
            :class="sidebarOpen ? '' : 'lg:justify-center lg:px-0'"
        >
            <div class="flex items-center gap-3" :class="sidebarOpen ? '' : 'lg:gap-0'">
                @if ($icon)
                    <span class="w-5 h-5 shrink-0 {!! $isActive ? 'text-[#00B7FF]' : 'text-slate-400 group-hover:text-slate-600' !!}">{!! $icon !!}</span>
                @endif
                <span :class="sidebarOpen ? 'inline' : 'lg:hidden'">{{ $title }}</span>
            </div>
            <div class="flex items-center gap-1.5" :class="sidebarOpen ? 'flex' : 'lg:hidden'">
                @if ($badge)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#FF8383]/20 text-[#FF8383]">{{ $badge }}</span>
                @endif
                <svg
                    class="w-4 h-4 text-slate-400 transition-transform duration-200"
                    :class="{ 'rotate-90': open }"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </div>
        </button>

        {{-- Expanded Submenu --}}
        <div
            x-show="open && (sidebarOpen || window.innerWidth < 1024)"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-cloak
            class="pl-9 pr-2 py-1 space-y-1"
        >
            {{ $slot }}
        </div>

        {{-- Liquid Glass Floating Popover on Hover (Desktop Collapsed Mode) --}}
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
                @mouseenter="clearTimeout(closeTimer)"
                @mouseleave="scheduleClose()"
                :style="`top: ${popTop}px; left: ${popLeft}px;`"
                class="hidden lg:block fixed z-[100] min-w-52 max-h-[70vh] overflow-y-auto rounded-2xl border border-white/70 dark:border-slate-700/70 bg-white/80 dark:bg-slate-900/85 backdrop-blur-xl shadow-xl shadow-sky-500/15 ring-1 ring-slate-900/5 p-2.5"
            >
                <p class="px-2.5 pb-1.5 mb-1 text-xs font-extrabold text-slate-800 dark:text-slate-100 border-b border-slate-200/60 dark:border-slate-700/60">
                    {{ $title }}
                </p>
                <div class="space-y-0.5">
                    {{ $slot }}
                </div>
            </div>
        </template>
    </div>
@else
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
            href="{{ $url }}"
            {{ $attributes->merge([
                'class' => 'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 ' .
                    ($isActive
                        ? 'bg-gradient-to-r from-[#00B7FF] to-[#00B7FF]/90 text-white font-semibold shadow-md shadow-[#00B7FF]/25'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white')
            ]) }}
            :class="sidebarOpen ? '' : 'lg:justify-center lg:px-0'"
        >
            <div class="flex items-center gap-3 min-w-0" :class="sidebarOpen ? '' : 'lg:gap-0'">
                @if ($icon)
                    <span class="w-5 h-5 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200' }}">{!! $icon !!}</span>
                @endif
                <span class="truncate" :class="sidebarOpen ? 'inline' : 'lg:hidden'">{{ $title }}</span>
            </div>

            @if ($badge)
                <span
                    class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-[#FF8383]/15 text-[#FF8383]' }}"
                    :class="sidebarOpen ? 'inline-flex' : 'lg:hidden'"
                >
                    {{ $badge }}
                </span>
            @endif
        </a>

        {{-- Liquid Glass Floating Tooltip on Hover (Desktop Collapsed Mode) --}}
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
                class="hidden lg:flex pointer-events-none fixed -translate-y-1/2 z-[100] items-center gap-2 whitespace-nowrap rounded-2xl border border-white/70 dark:border-slate-700/70 bg-white/80 dark:bg-slate-900/85 backdrop-blur-xl px-3.5 py-2 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-xl shadow-sky-500/15 ring-1 ring-slate-900/5"
            >
                <span>{{ $title }}</span>
                @if ($badge)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-[#FF8383]/15 text-[#FF8383]">{{ $badge }}</span>
                @endif
            </div>
        </template>
    </div>
@endif

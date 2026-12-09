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
    <div x-data="{ open: {{ $isActive ? 'true' : 'false' }} }" class="space-y-1">
        <button
            type="button"
            @click="open = !open"
            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ $isActive ? 'text-[#00B7FF] bg-[#00B7FF]/10 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}"
        >
            <div class="flex items-center gap-3">
                @if ($icon)
                    <span class="w-5 h-5 shrink-0 {!! $isActive ? 'text-[#00B7FF]' : 'text-slate-400 group-hover:text-slate-600' !!}">{!! $icon !!}</span>
                @endif
                <span>{{ $title }}</span>
            </div>
            <div class="flex items-center gap-1.5">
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

        <div
            x-show="open"
            x-collapse
            x-cloak
            class="pl-9 pr-2 py-1 space-y-1"
        >
            {{ $slot }}
        </div>
    </div>
@else
    <a
        href="{{ $url }}"
        {{ $attributes->merge([
            'class' => 'group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 ' .
                ($isActive
                    ? 'bg-gradient-to-r from-[#00B7FF] to-[#00B7FF]/90 text-white font-semibold shadow-md shadow-[#00B7FF]/25'
                    : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white')
        ]) }}
    >
        <div class="flex items-center gap-3 min-w-0">
            @if ($icon)
                <span class="w-5 h-5 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200' }}">{!! $icon !!}</span>
            @endif
            <span class="truncate">{{ $title }}</span>
        </div>

        @if ($badge)
            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-[#FF8383]/15 text-[#FF8383]' }}">
                {{ $badge }}
            </span>
        @endif
    </a>
@endif

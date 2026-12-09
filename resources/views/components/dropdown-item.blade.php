@props([
    'href' => null,
    'icon' => null,
    'active' => false,
])

@php
    $classes = 'w-full flex items-center gap-2.5 px-4 py-2 text-xs font-medium transition-colors ' .
        ($active
            ? 'text-[#00B7FF] bg-[#00B7FF]/10 font-semibold'
            : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="w-4 h-4 text-slate-400 shrink-0">{!! $icon !!}</span>
        @endif
        <span class="truncate">{{ $slot }}</span>
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="w-4 h-4 text-slate-400 shrink-0">{!! $icon !!}</span>
        @endif
        <span class="truncate">{{ $slot }}</span>
    </button>
@endif

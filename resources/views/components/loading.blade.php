@props([
    'size' => 'md',
    'color' => 'primary',
    'overlay' => false,
    'text' => null,
])

@php
    $sizeClasses = [
        'xs' => 'w-3.5 h-3.5',
        'sm' => 'w-4 h-4',
        'md' => 'w-6 h-6',
        'lg' => 'w-8 h-8',
        'xl' => 'w-12 h-12',
    ][$size] ?? 'w-6 h-6';

    $colorClasses = [
        'primary' => 'text-[#00B7FF]',
        'coral' => 'text-[#FF8383]',
        'white' => 'text-white',
        'current' => 'text-current',
    ][$color] ?? 'text-[#00B7FF]';
@endphp

@if ($overlay)
    <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex flex-col items-center justify-center gap-3">
        <svg class="animate-spin {{ $sizeClasses }} {{ $colorClasses }}" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        @if ($text)
            <p class="text-sm font-semibold text-white tracking-wide">{{ $text }}</p>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
        <svg class="animate-spin {{ $sizeClasses }} {{ $colorClasses }}" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        @if ($text)
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $text }}</span>
        @endif
    </div>
@endif

@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'loading' => false,
    'disabled' => false,
])

@php
    $baseClasses = "inline-flex items-center justify-center font-semibold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed select-none rounded-xl active:scale-[0.98]";

    $sizeClasses = [
        'sm' => 'px-3 py-1.5 text-xs gap-1.5',
        'md' => 'px-4 py-2.5 text-sm gap-2',
        'lg' => 'px-5 py-3 text-base gap-2.5',
    ][$size] ?? 'px-4 py-2.5 text-sm gap-2';

    $variantClasses = [
        'primary' => 'bg-[#00B7FF] text-white hover:bg-[#009de0] hover:shadow-lg hover:shadow-[#00B7FF]/25 focus:ring-[#00B7FF]',
        'coral' => 'bg-[#FF8383] text-white hover:bg-[#fa6a6a] hover:shadow-lg hover:shadow-[#FF8383]/25 focus:ring-[#FF8383]',
        'gradient' => 'bg-gradient-to-r from-[#00B7FF] to-[#FF8383] text-white hover:opacity-95 hover:shadow-lg hover:shadow-[#00B7FF]/20 focus:ring-[#00B7FF]',
        'secondary' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 focus:ring-slate-400',
        'outline' => 'border-2 border-[#00B7FF] text-[#00B7FF] hover:bg-[#00B7FF] hover:text-white focus:ring-[#00B7FF]',
        'outline-coral' => 'border-2 border-[#FF8383] text-[#FF8383] hover:bg-[#FF8383] hover:text-white focus:ring-[#FF8383]',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-500 hover:shadow-lg hover:shadow-rose-500/25',
        'success' => 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500 hover:shadow-lg hover:shadow-emerald-500/25',
        'ghost' => 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 focus:ring-slate-300',
    ][$variant] ?? 'bg-[#00B7FF] text-white hover:bg-[#009de0] focus:ring-[#00B7FF]';

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon && $iconPosition === 'left' && !$loading)
            <span class="shrink-0">{!! $icon !!}</span>
        @endif

        @if ($loading)
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @endif

        <span>{{ $slot }}</span>

        @if ($icon && $iconPosition === 'right' && !$loading)
            <span class="shrink-0">{!! $icon !!}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $disabled || $loading ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @elseif ($icon && $iconPosition === 'left')
            <span class="shrink-0">{!! $icon !!}</span>
        @endif

        <span>{{ $slot }}</span>

        @if ($icon && $iconPosition === 'right' && !$loading)
            <span class="shrink-0">{!! $icon !!}</span>
        @endif
    </button>
@endif

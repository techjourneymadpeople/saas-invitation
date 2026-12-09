@props([
    'title' => null,
    'subtitle' => null,
    'header' => null,
    'actions' => null,
    'footer' => null,
    'variant' => 'default',
])

@php
    $variantClasses = [
        'default' => 'bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm shadow-slate-200/50 dark:shadow-none',
        'glass' => 'bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border border-white/20 dark:border-slate-800/80 shadow-lg shadow-slate-200/40 dark:shadow-none',
        'flat' => 'bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800',
        'gradient-border' => 'relative bg-white dark:bg-slate-900 p-[1px] rounded-2xl bg-gradient-to-r from-[#00B7FF] to-[#FF8383]',
    ][$variant] ?? 'bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm';
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl transition-all duration-200 {$variantClasses}"]) }}>
    @if ($header || $title || $actions)
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
            @if ($header)
                {{ $header }}
            @else
                <div>
                    @if ($title)
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 tracking-tight flex items-center gap-2">
                            {{ $title }}
                        </h3>
                    @endif
                    @if ($subtitle)
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif

            @if ($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="px-5 py-3.5 bg-slate-50/75 dark:bg-slate-800/30 border-t border-slate-100 dark:border-slate-800 rounded-b-2xl flex items-center justify-between">
            {{ $footer }}
        </div>
    @endif
</div>

@props([
    'variant' => 'primary',
    'size' => 'md',
    'dot' => false,
])

@php
    $sizeClasses = [
        'sm' => 'px-2 py-0.5 text-[11px] gap-1',
        'md' => 'px-2.5 py-1 text-xs gap-1.5',
        'lg' => 'px-3 py-1.5 text-sm gap-2',
    ][$size] ?? 'px-2.5 py-1 text-xs gap-1.5';

    $variantClasses = [
        'primary' => 'bg-[#00B7FF]/10 text-[#00B7FF] border border-[#00B7FF]/20',
        'coral' => 'bg-[#FF8383]/10 text-[#FF8383] border border-[#FF8383]/20',
        'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20',
        'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20',
        'danger' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20',
        'info' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20',
        'neutral' => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700',
    ][$variant] ?? 'bg-[#00B7FF]/10 text-[#00B7FF] border border-[#00B7FF]/20';

    $dotColors = [
        'primary' => 'bg-[#00B7FF]',
        'coral' => 'bg-[#FF8383]',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-sky-500',
        'neutral' => 'bg-slate-400',
    ][$variant] ?? 'bg-[#00B7FF]';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-medium rounded-full select-none {$sizeClasses} {$variantClasses}"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColors }} animate-pulse"></span>
    @endif
    <span>{{ $slot }}</span>
</span>

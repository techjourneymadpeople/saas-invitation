@props([
    'name' => 'User',
    'src' => null,
    'size' => 'md',
    'dot' => false,
    'status' => 'online',
])

@php
    $sizeClasses = [
        'xs' => 'w-7 h-7 text-[10px]',
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-10 h-10 text-sm',
        'lg' => 'w-12 h-12 text-base',
        'xl' => 'w-16 h-16 text-lg',
    ][$size] ?? 'w-10 h-10 text-sm';

    $statusDotSizes = [
        'xs' => 'w-2 h-2',
        'sm' => 'w-2.5 h-2.5',
        'md' => 'w-3 h-3',
        'lg' => 'w-3.5 h-3.5',
        'xl' => 'w-4 h-4',
    ][$size] ?? 'w-3 h-3';

    $statusColors = [
        'online' => 'bg-emerald-500',
        'offline' => 'bg-slate-400',
        'busy' => 'bg-[#FF8383]',
    ][$status] ?? 'bg-emerald-500';

    // Generate initials from name (up to 2 chars)
    $words = explode(' ', trim($name));
    $initials = '';
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($name, 0, 2));
    }
@endphp

<div class="relative inline-flex shrink-0 select-none">
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $name }}"
            {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full object-cover ring-2 ring-white dark:ring-slate-900"]) }}
        />
    @else
        <div
            {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full bg-gradient-to-tr from-[#00B7FF] to-[#FF8383] text-white font-bold flex items-center justify-center shadow-xs ring-2 ring-white dark:ring-slate-900"]) }}
        >
            <span>{{ $initials }}</span>
        </div>
    @endif

    @if ($dot)
        <span
            class="absolute bottom-0 right-0 {{ $statusDotSizes }} {{ $statusColors }} rounded-full ring-2 ring-white dark:ring-slate-900"
            title="{{ ucfirst($status) }}"
        ></span>
    @endif
</div>

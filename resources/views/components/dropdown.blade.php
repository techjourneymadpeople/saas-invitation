@props([
    'align' => 'right',
    'width' => '48',
    'contentClasses' => 'py-1 bg-white dark:bg-slate-900',
])

@php
    $alignmentClasses = [
        'left' => 'origin-top-left left-0',
        'top' => 'origin-top',
        'right' => 'origin-top-right right-0',
    ][$align] ?? 'origin-top-right right-0';

    $widthClasses = [
        '48' => 'w-48',
        '56' => 'w-56',
        '64' => 'w-64',
    ][$width] ?? 'w-48';
@endphp

<div
    class="relative inline-block text-left"
    x-data="{ open: false }"
    @click.outside="open = false"
    @close.stop="open = false"
>
    <div @click="open = !open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute z-50 mt-2 {{ $widthClasses }} rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-800 {{ $alignmentClasses }} overflow-hidden"
        style="display: none;"
        @click="open = false"
    >
        <div class="rounded-2xl {{ $contentClasses }}">
            {{ $slot }}
        </div>
    </div>
</div>

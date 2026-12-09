@props([
    'tabs' => [],
    'default' => null,
])

@php
    $defaultTab = $default ?? (array_key_first($tabs) ?? '');
@endphp

<div
    x-data="{ activeTab: '{{ $defaultTab }}' }"
    class="w-full space-y-4"
>
    <!-- Tab Nav List -->
    <div class="border-b border-slate-200 dark:border-slate-800">
        <nav class="flex space-x-2 sm:space-x-4 overflow-x-auto pb-px" aria-label="Tabs">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    @click="activeTab = '{{ $key }}'"
                    :class="activeTab === '{{ $key }}'
                        ? 'border-[#00B7FF] text-[#00B7FF] font-bold border-b-2'
                        : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 hover:border-slate-300 font-medium'"
                    class="whitespace-nowrap py-2.5 px-3 text-xs sm:text-sm transition-all focus:outline-none"
                >
                    {{ $label }}
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Tab Panels Container -->
    <div class="pt-2">
        {{ $slot }}
    </div>
</div>

@props([
    'title' => 'Tidak Ada Data Ditemukan',
    'description' => 'Data yang Anda cari belum tersedia atau belum ditambahkan.',
    'actionText' => null,
    'actionHref' => null,
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center p-8 text-center']) }}>
    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-[#00B7FF]/10 to-[#FF8383]/10 border border-[#00B7FF]/20 flex items-center justify-center mb-4 text-[#00B7FF] shadow-xs">
        @if ($icon)
            {!! $icon !!}
        @else
            <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
        @endif
    </div>

    <h4 class="text-base font-bold text-slate-800 dark:text-slate-100 tracking-tight mb-1">
        {{ $title }}
    </h4>

    @if ($description)
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mb-5 leading-relaxed">
            {{ $description }}
        </p>
    @endif

    @if ($actionText && $actionHref)
        <x-button variant="gradient" size="sm" :href="$actionHref">
            {{ $actionText }}
        </x-button>
    @elseif (isset($action))
        {{ $action }}
    @endif
</div>

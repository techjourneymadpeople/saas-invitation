@props([
    'title' => 'Menuju Hari Bahagia',
    'targetDate' => null,
    'variant' => 'cards',
])

@php
    $isoTarget = $targetDate instanceof \Carbon\CarbonInterface
        ? $targetDate->toIso8601String()
        : (string) ($targetDate ?? '');
@endphp

<section
    {{ $attributes->merge(['class' => 'flex flex-col items-center gap-4 px-5 py-8 text-center']) }}
    data-block="countdown"
    data-variant="{{ $variant }}"
    data-target="{{ $isoTarget }}"
>
    @if ($title)
        <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    <div data-countdown-grid class="flex flex-wrap items-center justify-center gap-2.5">
        <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
            <span class="block text-xl font-extrabold text-slate-900" data-part="days">00</span>
            <span class="text-[11px] font-medium text-slate-500">Hari</span>
        </div>
        <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
            <span class="block text-xl font-extrabold text-slate-900" data-part="hours">00</span>
            <span class="text-[11px] font-medium text-slate-500">Jam</span>
        </div>
        <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
            <span class="block text-xl font-extrabold text-slate-900" data-part="minutes">00</span>
            <span class="text-[11px] font-medium text-slate-500">Menit</span>
        </div>
        <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
            <span class="block text-xl font-extrabold text-slate-900" data-part="seconds">00</span>
            <span class="text-[11px] font-medium text-slate-500">Detik</span>
        </div>
    </div>

    <p data-countdown-finished class="hidden rounded-full bg-emerald-50 px-4 py-1.5 text-xs font-semibold text-emerald-700">
        Acara Sedang Berlangsung / Telah Dimulai
    </p>
</section>

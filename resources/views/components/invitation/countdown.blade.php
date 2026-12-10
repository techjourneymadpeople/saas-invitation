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
    x-data="{
        targetMs: Date.parse('{{ $isoTarget }}'),
        days: '00',
        hours: '00',
        minutes: '00',
        seconds: '00',
        finished: false,
        timer: null,
        init() {
            this.update();
            this.timer = setInterval(() => this.update(), 1000);
        },
        update() {
            if (Number.isNaN(this.targetMs)) {
                this.finished = true;
                return;
            }
            const diff = this.targetMs - Date.now();
            if (diff <= 0) {
                this.finished = true;
                this.days = '00';
                this.hours = '00';
                this.minutes = '00';
                this.seconds = '00';
                if (this.timer) clearInterval(this.timer);
                return;
            }
            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            const s = Math.floor((diff % 60000) / 1000);
            this.days = String(d).padStart(2, '0');
            this.hours = String(h).padStart(2, '0');
            this.minutes = String(m).padStart(2, '0');
            this.seconds = String(s).padStart(2, '0');
        }
    }"
    {{ $attributes->merge(['class' => 'flex flex-col items-center gap-4 px-5 py-8 text-center']) }}
    data-block="countdown"
    data-variant="{{ $variant }}"
>
    @if ($title)
        <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    <template x-if="!finished">
        <div class="flex flex-wrap items-center justify-center gap-2.5">
            <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
                <span class="block text-xl font-extrabold text-slate-900" x-text="days">00</span>
                <span class="text-[11px] font-medium text-slate-500">Hari</span>
            </div>
            <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
                <span class="block text-xl font-extrabold text-slate-900" x-text="hours">00</span>
                <span class="text-[11px] font-medium text-slate-500">Jam</span>
            </div>
            <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
                <span class="block text-xl font-extrabold text-slate-900" x-text="minutes">00</span>
                <span class="text-[11px] font-medium text-slate-500">Menit</span>
            </div>
            <div class="min-w-16 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-xs">
                <span class="block text-xl font-extrabold text-slate-900" x-text="seconds">00</span>
                <span class="text-[11px] font-medium text-slate-500">Detik</span>
            </div>
        </div>
    </template>

    <template x-if="finished">
        <p class="rounded-full bg-emerald-50 px-4 py-1.5 text-xs font-semibold text-emerald-700">
            Acara Sedang Berlangsung / Telah Dimulai
        </p>
    </template>
</section>

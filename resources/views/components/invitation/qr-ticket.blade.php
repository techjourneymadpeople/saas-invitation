@props([
    'guest' => null,
    'title' => 'Tiket QR Check-In',
])

@if ($guest)
    @php
        $qrSvg = app(\App\Services\GuestQrService::class)->renderSvg($guest, 200);
    @endphp
    <section
        class="px-5 py-8 border-t border-slate-100 bg-slate-50/60 text-center space-y-3"
        data-block="qr-ticket"
    >
        <h2 class="text-lg font-bold text-slate-900">{{ $title }}</h2>
        <p class="text-xs text-slate-600">
            Tunjukkan QR Code ini kepada panitia saat registrasi di lokasi acara.
        </p>

        <div class="mx-auto inline-flex flex-col items-center rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <div class="w-[200px] h-[200px] flex items-center justify-center">
                {!! $qrSvg !!}
            </div>
            <p class="mt-3 text-sm font-bold text-slate-900">{{ $guest->name }}</p>
            <p class="text-xs text-slate-500">
                {{ $guest->category?->name ?? 'Umum' }} &bull; {{ $guest->pax }} Pax
            </p>
        </div>
    </section>
@endif

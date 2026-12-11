<x-layouts.marketing
    :title="'Harga Paket — ' . config('app.name')"
    description="Pilih paket undangan digital sesuai kebutuhan acara, wedding organizer, maupun reseller."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    @if ($plans->isNotEmpty())
        @push('jsonld')
            @php
                $offersJsonLd = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => config('app.name') . ' Paket Langganan',
                    'offers' => $plans->map(fn ($plan) => [
                        '@type' => 'Offer',
                        'name' => $plan->name,
                        'price' => (string) $plan->price,
                        'priceCurrency' => 'IDR',
                        'availability' => 'https://schema.org/InStock',
                        'url' => route('marketing.pricing'),
                    ])->values()->all(),
                ];
            @endphp
            <script type="application/ld+json">{!! json_encode($offersJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endpush
    @endif

    <section class="mx-auto max-w-6xl px-4 py-14 space-y-10">
        <div class="text-center space-y-3">
            <h1 class="text-3xl font-extrabold text-slate-900">Pilihan Paket Transparan</h1>
            <p class="text-sm text-slate-600">Mulai gratis atau tingkatkan ke paket berbayar kapan saja.</p>
        </div>

        @if ($plans->isEmpty())
            <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Paket Sedang Disiapkan</h2>
                <p class="text-sm text-slate-600">Belum ada paket aktif yang ditampilkan saat ini. Hubungi tim kami untuk penawaran khusus acara atau WO Anda.</p>
                <a href="{{ route('marketing.contact') }}" class="inline-flex rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    Hubungi Kami
                </a>
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($plans as $plan)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 flex flex-col justify-between space-y-6">
                        <div class="space-y-3">
                            <h2 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h2>
                            <p class="text-3xl font-extrabold text-slate-900">
                                {{ $plan->price > 0 ? 'Rp ' . number_format($plan->price, 0, ',', '.') : 'Gratis' }}
                            </p>
                            <p class="text-xs text-slate-500">Masa aktif {{ $plan->duration_days }} hari</p>

                            <ul class="pt-3 space-y-2 text-sm text-slate-700 border-t border-slate-100">
                                <li>Maks. {{ $plan->limit('max_events', 0) }} acara aktif</li>
                                <li>Maks. {{ $plan->limit('max_guests_per_event', 0) }} tamu/acara</li>
                                <li>Kapasitas media {{ $plan->limit('max_media_mb', 0) }} MB</li>
                                <li>Template premium: {{ $plan->limit('premium_templates') ? 'Ya' : 'Tidak' }}</li>
                                <li>QR Check-in: {{ $plan->limit('qr_checkin') ? 'Ya' : 'Tidak' }}</li>
                            </ul>
                        </div>

                        <a
                            href="{{ route('register') }}"
                            onclick="window.trackMarketingEvent && window.trackMarketingEvent('sign_up_click', { location: 'pricing', plan: @json($plan->slug) })"
                            class="block w-full rounded-xl bg-slate-900 px-4 py-2.5 text-center text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            Mulai Sekarang
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.marketing>

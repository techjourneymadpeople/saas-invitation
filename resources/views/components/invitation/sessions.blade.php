@props([
    'title' => 'Rangkaian Acara',
    'sessions' => [],
    'variant' => 'cards',
    'showMap' => true,
])

<section
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="sessions"
    data-variant="{{ $variant }}"
>
    @if ($title)
        <h2 class="text-center text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    @if (empty($sessions) || (is_countable($sessions) && count($sessions) === 0))
        <p class="text-center text-sm text-slate-500">Belum ada sesi acara yang dijadwalkan.</p>
    @else
        <div class="flex flex-col gap-3">
            @foreach ($sessions as $session)
                @php
                    $sessionTitle = data_get($session, 'title', '');
                    $startsAt = data_get($session, 'starts_at');
                    $venueName = data_get($session, 'venue_name', '');
                    $address = data_get($session, 'address');
                    $lat = data_get($session, 'lat');
                    $lng = data_get($session, 'lng');
                    $livestreamUrl = data_get($session, 'livestream_url');
                    $formattedTime = $startsAt instanceof \Carbon\CarbonInterface
                        ? $startsAt->format('d M Y, H:i')
                        : (string) ($startsAt ?? '');
                @endphp
                <article class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <h3 class="text-base font-bold text-slate-900">{{ $sessionTitle }}</h3>

                    @if ($formattedTime !== '')
                        <p class="text-xs font-semibold text-slate-600">{{ $formattedTime }}</p>
                    @endif

                    @if ($venueName !== '')
                        <p class="text-sm font-medium text-slate-800">{{ $venueName }}</p>
                    @endif

                    @if ($address)
                        <p class="text-xs text-slate-500">{{ $address }}</p>
                    @endif

                    <div class="flex flex-wrap gap-2 pt-1">
                        @if ($showMap && $lat && $lng)
                            <a
                                href="https://maps.google.com/?q={{ urlencode($lat . ',' . $lng) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200"
                            >
                                Lihat Peta
                            </a>
                        @endif

                        @if ($livestreamUrl)
                            <a
                                href="{{ $livestreamUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100"
                            >
                                Tonton Livestream
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

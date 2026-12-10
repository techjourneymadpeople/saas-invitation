@props([
    'title' => 'Lokasi Acara',
    'venueName' => 'Gedung Pertemuan Nusantara',
    'address' => 'Jl. Medan Merdeka Barat No. 1, Jakarta Pusat',
    'lat' => -6.175392,
    'lng' => 106.827153,
    'zoom' => 15,
    'googleMapsUrl' => null,
])

@php
    $mapsLink = $googleMapsUrl ?: "https://maps.google.com/?q={$lat},{$lng}";
    $embedUrl = "https://maps.google.com/maps?q={$lat},{$lng}&z={$zoom}&output=embed";
@endphp

<section
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="map"
    data-zoom="{{ $zoom }}"
>
    @if ($title)
        <h2 class="text-center text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    <div class="mx-auto w-full max-w-md space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
            <iframe
                src="{{ $embedUrl }}"
                title="Peta Lokasi {{ $venueName }}"
                class="h-52 w-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
        </div>

        <div class="space-y-1">
            @if ($venueName)
                <p class="text-sm font-bold text-slate-900">{{ $venueName }}</p>
            @endif
            @if ($address)
                <p class="text-xs text-slate-600">{{ $address }}</p>
            @endif
        </div>

        <a
            href="{{ $mapsLink }}"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-800 transition-colors"
        >
            Buka di Google Maps
        </a>
    </div>
</section>

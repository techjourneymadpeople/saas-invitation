@props([
    'title' => 'Galeri Momen',
    'images' => [],
    'layout' => 'masonry', // masonry | carousel | polaroid
    'columns' => 2,
])

@php
    $normalizedImages = collect($images)->map(function ($item) {
        if (is_string($item)) {
            return ['url' => $item, 'caption' => ''];
        }
        return [
            'url' => (string) data_get($item, 'url', ''),
            'caption' => (string) data_get($item, 'caption', ''),
        ];
    })->filter(fn ($img) => $img['url'] !== '')->values();
@endphp

<section
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="gallery"
    data-layout="{{ $layout }}"
>
    @if ($title)
        <h2 class="text-center text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    @if ($normalizedImages->isEmpty())
        <p class="text-center text-sm text-slate-500">Belum ada foto di galeri.</p>
    @elseif ($layout === 'carousel')
        <div class="flex flex-col gap-3">
            <div class="relative overflow-hidden rounded-2xl bg-slate-100">
                @foreach ($normalizedImages as $index => $image)
                    <div data-gallery-slide class="w-full {{ $index === 0 ? '' : 'hidden' }}">
                        <img
                            src="{{ $image['url'] }}"
                            alt="{{ $image['caption'] ?: 'Foto Galeri ' . ($index + 1) }}"
                            class="h-64 w-full object-cover cursor-pointer"
                            loading="lazy"
                            data-gallery-open="{{ $image['url'] }}"
                        >
                        @if ($image['caption'])
                            <p class="bg-white/90 px-3 py-2 text-center text-xs text-slate-600">{{ $image['caption'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-2">
                <button type="button" data-gallery-prev class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                    &larr; Sebelumnya
                </button>
                <span class="text-xs text-slate-500" data-gallery-counter>1 / {{ $normalizedImages->count() }}</span>
                <button type="button" data-gallery-next class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                    Berikutnya &rarr;
                </button>
            </div>
        </div>
    @elseif ($layout === 'polaroid')
        <div class="flex flex-wrap justify-center gap-4">
            @foreach ($normalizedImages as $index => $image)
                <figure
                    data-gallery-open="{{ $image['url'] }}"
                    class="w-40 sm:w-44 cursor-pointer rounded-sm bg-white p-2 pb-5 shadow-md ring-1 ring-slate-200 transition-transform hover:scale-[1.02] {{ $index % 2 === 0 ? '-rotate-1' : 'rotate-1' }}"
                >
                    <img
                        src="{{ $image['url'] }}"
                        alt="{{ $image['caption'] ?: 'Foto Galeri ' . ($index + 1) }}"
                        class="h-36 w-full object-cover"
                        loading="lazy"
                    >
                    @if ($image['caption'])
                        <figcaption class="mt-2 text-center text-xs font-medium text-slate-600 truncate">
                            {{ $image['caption'] }}
                        </figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    @else
        <!-- Masonry layout -->
        <div class="{{ (int) $columns === 3 ? 'columns-2 sm:columns-3' : 'columns-2' }} gap-3 space-y-3">
            @foreach ($normalizedImages as $index => $image)
                <figure class="break-inside-avoid overflow-hidden rounded-xl bg-slate-100">
                    <img
                        src="{{ $image['url'] }}"
                        alt="{{ $image['caption'] ?: 'Foto Galeri ' . ($index + 1) }}"
                        class="w-full object-cover cursor-pointer"
                        loading="lazy"
                        data-gallery-open="{{ $image['url'] }}"
                    >
                </figure>
            @endforeach
        </div>
    @endif

    <!-- Lightbox Modal -->
    <div
        data-gallery-lightbox
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4"
    >
        <img data-gallery-lightbox-img src="" alt="Pratinjau Foto" class="max-h-[85vh] max-w-full rounded-xl object-contain">
    </div>
</section>

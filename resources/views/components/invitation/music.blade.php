@props([
    'title' => 'Musik Latar',
    'src' => null,
    'autoplay' => true,
    'loop' => true,
])

<div
    {{ $attributes->merge(['class' => 'flex items-center justify-center px-4 py-3']) }}
    data-block="music"
    data-autoplay="{{ $autoplay ? '1' : '0' }}"
>
    @if ($src)
        <audio src="{{ $src }}" @if($loop) loop @endif preload="none"></audio>
    @endif

    <button
        type="button"
        data-music-toggle
        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-800 shadow-sm hover:bg-slate-50"
        aria-pressed="false"
    >
        <span data-music-label>Putar Musik</span>
        <span class="text-slate-400">&bull; {{ $title }}</span>
    </button>
</div>

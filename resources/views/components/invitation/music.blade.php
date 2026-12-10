@props([
    'title' => 'Musik Latar',
    'src' => null,
    'autoplay' => true,
    'loop' => true,
])

<div
    x-data="{
        playing: false,
        hasSource: {{ $src ? 'true' : 'false' }},
        autoplay: {{ $autoplay ? 'true' : 'false' }},
        init() {
            window.addEventListener('invitation-opened', () => {
                if (this.autoplay && this.hasSource && !this.playing) {
                    this.play();
                }
            });
        },
        play() {
            if (!this.$refs.audio) return;
            this.$refs.audio.play().then(() => {
                this.playing = true;
            }).catch(() => {
                this.playing = false;
            });
        },
        pause() {
            if (!this.$refs.audio) return;
            this.$refs.audio.pause();
            this.playing = false;
        },
        toggle() {
            if (!this.hasSource) return;
            if (this.playing) {
                this.pause();
            } else {
                this.play();
            }
        }
    }"
    {{ $attributes->merge(['class' => 'flex items-center justify-center px-4 py-3']) }}
    data-block="music"
>
    @if ($src)
        <audio x-ref="audio" src="{{ $src }}" @if($loop) loop @endif preload="none"></audio>
    @endif

    <button
        type="button"
        @click="toggle()"
        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-800 shadow-sm hover:bg-slate-50"
        :aria-pressed="playing.toString()"
    >
        <span x-text="playing ? 'Jeda Musik' : 'Putar Musik'">Putar Musik</span>
        <span class="text-slate-400">&bull; {{ $title }}</span>
    </button>
</div>

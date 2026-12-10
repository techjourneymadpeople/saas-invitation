@props([
    'title' => '',
    'subtitle' => '',
    'guestName' => null,
    'ctaLabel' => 'Buka Undangan',
    'variant' => 'centered',
    'coverImage' => null,
])

<section
    x-data="{
        opened: false,
        openInvitation() {
            this.opened = true;
            this.$dispatch('invitation-opened');
            const target = document.getElementById('invitation-content');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        }
    }"
    {{ $attributes->merge(['class' => 'relative flex flex-col justify-center gap-4 px-5 py-12 text-center']) }}
    data-block="cover"
    data-variant="{{ $variant }}"
>
    @if ($coverImage)
        <div class="mx-auto w-full max-w-sm overflow-hidden rounded-2xl">
            <img
                src="{{ $coverImage }}"
                alt="{{ $title }}"
                class="h-56 w-full object-cover"
                loading="lazy"
            >
        </div>
    @endif

    @if ($subtitle !== '')
        <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">
            {{ $subtitle }}
        </p>
    @endif

    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
        {{ $title }}
    </h1>

    @if ($guestName)
        <div class="mx-auto rounded-xl bg-slate-100 px-4 py-2.5 text-sm text-slate-700">
            <span class="block text-xs text-slate-500">Kepada Yth.</span>
            <span class="font-bold text-slate-900">{{ $guestName }}</span>
        </div>
    @endif

    <div class="pt-2">
        <button
            type="button"
            @click="openInvitation()"
            class="inline-flex items-center justify-center rounded-full bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition-colors"
        >
            {{ $ctaLabel }}
        </button>
    </div>
</section>

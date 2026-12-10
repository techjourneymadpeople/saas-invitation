@props([
    'title' => 'Ucapan & Doa',
    'placeholder' => 'Tulis ucapan dan doa terbaik Anda...',
    'invitationSlug' => null,
    'guestCode' => null,
    'guestName' => null,
    'wishes' => [],
    'perPage' => 10,
    'submitUrl' => null,
    'listUrl' => null,
])

@php
    $resolvedSubmitUrl = $submitUrl ?? ($invitationSlug ? url("/api/public/invitations/{$invitationSlug}/wishes") : '');
    $resolvedListUrl = $listUrl ?? ($invitationSlug ? url("/api/public/invitations/{$invitationSlug}/wishes") : '');
    $mockMode = $resolvedSubmitUrl === '';

    $initialWishes = collect($wishes)->map(fn ($w) => [
        'id' => data_get($w, 'id'),
        'author_name' => (string) data_get($w, 'author_name', 'Tamu'),
        'message' => (string) data_get($w, 'message', ''),
        'created_at_human' => (string) data_get($w, 'created_at_human', 'Baru saja'),
    ])->values();

    if ($initialWishes->isEmpty() && $mockMode) {
        $initialWishes = collect([
            [
                'id' => 1,
                'author_name' => 'Keluarga Besar Hendra',
                'message' => 'Selamat menempuh hidup baru, semoga menjadi keluarga sakinah mawaddah warahmah.',
                'created_at_human' => '1 jam lalu',
            ],
            [
                'id' => 2,
                'author_name' => 'Rekan Kantor',
                'message' => 'Bahagia selalu dan lancar acaranya hingga hari H!',
                'created_at_human' => '3 jam lalu',
            ],
        ]);
    }
@endphp

<section
    x-data="{
        submitUrl: '{{ $resolvedSubmitUrl }}',
        listUrl: '{{ $resolvedListUrl }}',
        mockMode: {{ $mockMode ? 'true' : 'false' }},
        guestCode: '{{ $guestCode ?? '' }}',
        authorName: '{{ $guestName ?? '' }}',
        message: '',
        items: {{ Js::from($initialWishes) }},
        submitting: false,
        notice: '',
        errorMessage: '',
        async submitWish() {
            this.errorMessage = '';
            this.notice = '';
            this.submitting = true;

            if (this.mockMode) {
                this.items.unshift({
                    id: Date.now(),
                    author_name: this.authorName || 'Tamu Undangan',
                    message: this.message,
                    created_at_human: 'Baru saja (Pratinjau)',
                });
                this.message = '';
                this.notice = 'Ucapan ditambahkan pada mode pratinjau.';
                this.submitting = false;
                return;
            }

            try {
                const response = await fetch(this.submitUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        guest_code: this.guestCode || null,
                        author_name: this.authorName,
                        message: this.message,
                    }),
                });
                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal mengirim ucapan.');
                }
                this.message = '';
                this.notice = payload.message || 'Ucapan Anda telah diterima dan menunggu moderasi.';
            } catch (err) {
                this.errorMessage = err.message || 'Terjadi kesalahan saat mengirim ucapan.';
            } finally {
                this.submitting = false;
            }
        }
    }"
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="wishes"
    data-endpoint="{{ $resolvedSubmitUrl }}"
    data-per-page="{{ $perPage }}"
>
    @if ($title)
        <h2 class="text-center text-xl font-bold text-slate-900">{{ $title }}</h2>
    @endif

    <form @submit.prevent="submitWish()" class="mx-auto w-full max-w-md space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <input
            type="text"
            x-model="authorName"
            required
            placeholder="Nama Anda"
            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        >
        <textarea
            rows="3"
            x-model="message"
            required
            placeholder="{{ $placeholder }}"
            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        ></textarea>

        <p x-show="errorMessage" x-text="errorMessage" x-cloak class="text-xs font-medium text-rose-600"></p>
        <p x-show="notice" x-text="notice" x-cloak class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700"></p>

        <button
            type="submit"
            :disabled="submitting"
            class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition-colors"
        >
            <span x-show="!submitting">Kirim Ucapan</span>
            <span x-show="submitting" x-cloak>Mengirim...</span>
        </button>
    </form>

    <div class="mx-auto w-full max-w-md space-y-2.5">
        <template x-for="item in items" :key="item.id">
            <article class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-slate-900" x-text="item.author_name"></h3>
                    <span class="text-[11px] text-slate-400" x-text="item.created_at_human"></span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed" x-text="item.message"></p>
            </article>
        </template>
    </div>
</section>

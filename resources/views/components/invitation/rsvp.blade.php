@props([
    'title' => 'Konfirmasi Kehadiran (RSVP)',
    'subtitle' => 'Mohon konfirmasi kehadiran Anda.',
    'invitationSlug' => null,
    'guestCode' => null,
    'guestName' => null,
    'sessions' => [],
    'allowMaybe' => true,
    'submitUrl' => null,
])

@php
    $resolvedSubmitUrl = $submitUrl ?? ($invitationSlug ? url("/api/public/invitations/{$invitationSlug}/rsvp") : '');
    $mockMode = $resolvedSubmitUrl === '';
    $sessionItems = collect($sessions)->map(fn ($s) => [
        'id' => data_get($s, 'id'),
        'title' => (string) data_get($s, 'title', ''),
    ])->filter(fn ($s) => $s['title'] !== '')->values();

    if ($sessionItems->isEmpty() && $mockMode) {
        $sessionItems = collect([
            ['id' => 1, 'title' => 'Akad Nikah'],
            ['id' => 2, 'title' => 'Resepsi'],
        ]);
    }
@endphp

<section
    x-data="{
        submitUrl: '{{ $resolvedSubmitUrl }}',
        mockMode: {{ $mockMode ? 'true' : 'false' }},
        guestCode: '{{ $guestCode ?? '' }}',
        guestName: '{{ $guestName ?? '' }}',
        status: 'attending',
        pax: 1,
        sessionIds: [],
        note: '',
        submitting: false,
        submitted: false,
        feedback: '',
        errorMessage: '',
        async submitRsvp() {
            this.errorMessage = '';
            this.submitting = true;

            if (this.mockMode) {
                this.submitted = true;
                this.feedback = 'Terima kasih, konfirmasi kehadiran (simulasi pratinjau) tercatat.';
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
                        guest_name: this.guestName,
                        status: this.status,
                        pax: Number(this.pax),
                        session_ids: this.sessionIds,
                        note: this.note,
                    }),
                });
                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal mengirim konfirmasi.');
                }
                this.submitted = true;
                this.feedback = payload.message || 'Terima kasih, konfirmasi kehadiran Anda telah tersimpan.';
            } catch (err) {
                this.errorMessage = err.message || 'Terjadi kesalahan saat mengirim RSVP.';
            } finally {
                this.submitting = false;
            }
        }
    }"
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="rsvp"
    data-endpoint="{{ $resolvedSubmitUrl }}"
>
    <div class="text-center space-y-1">
        @if ($title)
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="text-xs text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    <form @submit.prevent="submitRsvp()" class="mx-auto w-full max-w-md space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tamu</label>
            <input
                type="text"
                x-model="guestName"
                required
                placeholder="Nama lengkap Anda"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kehadiran</label>
            <select x-model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                <option value="attending">Hadir</option>
                <option value="declined">Tidak Hadir</option>
                @if ($allowMaybe)
                    <option value="maybe">Masih Ragu</option>
                @endif
            </select>
        </div>

        <div x-show="status !== 'declined'">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Tamu (Pax)</label>
            <input
                type="number"
                min="1"
                max="20"
                x-model="pax"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
        </div>

        @if ($sessionItems->isNotEmpty())
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sesi yang Dihadiri</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($sessionItems as $sessionItem)
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700">
                            <input type="checkbox" value="{{ $sessionItem['id'] }}" x-model="sessionIds">
                            <span>{{ $sessionItem['title'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
            <textarea
                rows="2"
                x-model="note"
                placeholder="Catatan singkat..."
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            ></textarea>
        </div>

        <p x-show="errorMessage" x-text="errorMessage" x-cloak class="text-xs font-medium text-rose-600"></p>
        <p x-show="submitted" x-text="feedback" x-cloak class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700"></p>

        <button
            type="submit"
            :disabled="submitting"
            class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition-colors"
        >
            <span x-show="!submitting">Kirim Konfirmasi</span>
            <span x-show="submitting" x-cloak>Mengirim...</span>
        </button>
    </form>
</section>

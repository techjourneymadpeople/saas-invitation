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
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="rsvp"
    data-endpoint="{{ $resolvedSubmitUrl }}"
    data-mock="{{ $mockMode ? '1' : '0' }}"
    data-guest-code="{{ $guestCode ?? '' }}"
>
    <div class="text-center space-y-1">
        @if ($title)
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="text-xs text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    <form class="mx-auto w-full max-w-md space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tamu</label>
            <input
                type="text"
                name="guest_name"
                value="{{ $guestName ?? '' }}"
                required
                placeholder="Nama lengkap Anda"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kehadiran</label>
            <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                <option value="attending">Hadir</option>
                <option value="declined">Tidak Hadir</option>
                @if ($allowMaybe)
                    <option value="maybe">Masih Ragu</option>
                @endif
            </select>
        </div>

        <div data-pax-group>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Tamu (Pax)</label>
            <input
                type="number"
                name="pax"
                value="1"
                min="1"
                max="20"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
        </div>

        @if ($sessionItems->isNotEmpty())
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sesi yang Dihadiri</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($sessionItems as $sessionItem)
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700">
                            <input type="checkbox" name="session_ids[]" value="{{ $sessionItem['id'] }}">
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
                name="note"
                placeholder="Catatan singkat..."
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            ></textarea>
        </div>

        <p data-rsvp-error class="hidden text-xs font-medium text-rose-600"></p>
        <p data-rsvp-feedback class="hidden rounded-xl bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700"></p>

        <button
            type="submit"
            class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition-colors"
        >
            Kirim Konfirmasi
        </button>
    </form>
</section>

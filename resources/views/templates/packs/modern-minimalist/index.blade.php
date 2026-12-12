@php
    $coupleNames = data_get($tokenData, 'couple.names', $event?->name ?? 'Undangan Digital');
    $couplePhoto = data_get($tokenData, 'couple.photo');
    $eventTitle = data_get($tokenData, 'event.title', $event?->type?->label() ?? 'Acara Spesial');
    $eventLocation = data_get($tokenData, 'event.location', $sessions->first()?->venue_name ?? 'Lokasi Acara');
    $greeting = data_get($tokenData, 'invitation.greeting', 'Kami mengundang Anda untuk menjadi bagian dari hari bahagia kami.');
    $closingText = data_get($tokenData, 'content.closing_text', 'Terima kasih atas doa dan kehadiran Anda.');
    $isDemoMode = $isDemo ?? false;
@endphp

<div class="bg-white text-slate-900">
    {{-- Cover Minimalis --}}
    <section class="px-6 pt-10 pb-8 text-center border-b border-slate-100">
        <span class="inline-block px-3 py-1 rounded-full bg-slate-100 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">
            {{ $eventTitle }}
        </span>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-950">{{ $coupleNames }}</h1>
        @if ($couplePhoto)
            <div class="mt-6 overflow-hidden rounded-3xl border border-slate-100 shadow-sm">
                <img src="{{ $couplePhoto }}" alt="{{ $coupleNames }}" class="w-full h-64 object-cover" loading="lazy">
            </div>
        @endif
        <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3">
            <p class="text-[11px] text-slate-400 uppercase tracking-wider">Kepada Yth.</p>
            <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $guest?->name ?: 'Tamu Undangan' }}</p>
        </div>
        <a href="#invitation-content" class="mt-5 inline-flex items-center justify-center px-6 py-2.5 rounded-full bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
            Lihat Detail Acara &darr;
        </a>
    </section>

    <div id="invitation-content" class="px-5 py-8 space-y-7">
        <section class="text-center">
            <p class="text-sm leading-relaxed text-slate-600">{{ $greeting }}</p>
        </section>

        <x-invitation.countdown :target-date="data_get($tokenData, 'event.starts_at')" />
        <x-invitation.sessions :sessions="$sessions" />
        <x-invitation.map :venue-name="$eventLocation" />

        @if (! $isDemoMode && $invitation)
            <x-invitation.rsvp
                :invitation-slug="$invitation->slug"
                :guest-code="$guest?->code"
                :guest-name="$guest?->name"
                :sessions="$sessions"
            />
            <x-invitation.wishes
                :invitation-slug="$invitation->slug"
                :guest-code="$guest?->code"
                :guest-name="$guest?->name"
                :wishes="$approvedWishes ?? []"
            />
        @endif

        <x-invitation.gift :accounts="$giftAccounts ?? []" />
        <x-invitation.qr-ticket :guest="$guest" />

        @if (!empty($music))
            <x-invitation.music
                :title="$music['title'] ?? 'Musik Latar'"
                :src="$music['url'] ?? null"
                :autoplay="(bool) ($music['autoplay'] ?? true)"
                :loop="(bool) ($music['loop'] ?? true)"
            />
        @endif

        <footer class="pt-6 border-t border-slate-100 text-center space-y-1.5">
            <p class="text-xs text-slate-500">{{ $closingText }}</p>
            <p class="text-base font-extrabold text-slate-900">{{ $coupleNames }}</p>
        </footer>
    </div>
</div>

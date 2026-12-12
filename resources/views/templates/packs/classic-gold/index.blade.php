@php
    $coupleNames = data_get($tokenData, 'couple.names', $event?->name ?? 'Undangan Digital');
    $couplePhoto = data_get($tokenData, 'couple.photo');
    $eventTitle = data_get($tokenData, 'event.title', $event?->type?->label() ?? 'Acara Spesial');
    $eventLocation = data_get($tokenData, 'event.location', $sessions->first()?->venue_name ?? 'Lokasi Acara');
    $greeting = data_get($tokenData, 'invitation.greeting', 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami mengundang Anda untuk hadir di hari bahagia kami.');
    $quoteText = data_get($tokenData, 'content.quote_text');
    $quoteSource = data_get($tokenData, 'content.quote_source');
    $closingText = data_get($tokenData, 'content.closing_text', 'Terima kasih atas doa restu dan kehadiran Anda.');
    $isDemoMode = $isDemo ?? false;
@endphp

<div class="bg-[#fcfaf5] text-stone-800">
    {{-- Cover Klasik Emas --}}
    <section class="relative px-6 py-12 text-center bg-gradient-to-b from-[#2c2115] via-[#3a2b1a] to-[#1f170f] text-amber-50 overflow-hidden">
        <div class="mx-auto max-w-xs border border-amber-300/35 rounded-3xl p-6 bg-black/20 backdrop-blur-xs">
            <p class="text-[11px] uppercase tracking-[0.25em] text-amber-300 font-semibold">{{ $eventTitle }}</p>
            @if ($couplePhoto)
                <img src="{{ $couplePhoto }}" alt="{{ $coupleNames }}" class="w-28 h-28 mx-auto mt-4 rounded-full object-cover border-2 border-amber-300/70 shadow-lg" loading="lazy">
            @endif
            <h1 class="mt-4 text-3xl font-serif font-bold tracking-wide text-amber-100">{{ $coupleNames }}</h1>
            <div class="mt-5 pt-4 border-t border-amber-200/20">
                <p class="text-[11px] uppercase tracking-wider text-amber-200/80">Kepada Yth.</p>
                <p class="mt-1 text-base font-bold text-white">{{ $guest?->name ?: 'Tamu Undangan' }}</p>
            </div>
            <a href="#invitation-content" class="mt-5 inline-block px-5 py-2.5 rounded-full bg-amber-400 text-stone-950 text-xs font-bold tracking-wide shadow-md hover:bg-amber-300 transition">
                Buka Undangan
            </a>
        </div>
    </section>

    <div id="invitation-content" class="px-5 py-8 space-y-8">
        {{-- Salam & Kutipan --}}
        <section class="text-center space-y-4">
            <p class="text-sm leading-relaxed text-stone-600">{{ $greeting }}</p>
            @if ($quoteText)
                <blockquote class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-center">
                    <p class="text-xs italic leading-relaxed text-stone-700">"{{ $quoteText }}"</p>
                    @if ($quoteSource)
                        <footer class="mt-2 text-[11px] font-bold text-amber-800">— {{ $quoteSource }}</footer>
                    @endif
                </blockquote>
            @endif
        </section>

        {{-- Profil Mempelai --}}
        @if (data_get($tokenData, 'couple.bride_name') || data_get($tokenData, 'couple.groom_name'))
            <section class="grid grid-cols-1 gap-3 text-center">
                @if (data_get($tokenData, 'couple.bride_name'))
                    <div class="rounded-2xl border border-amber-200/80 bg-white p-5 shadow-xs">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-amber-700">Mempelai Wanita</p>
                        <h2 class="mt-1 text-lg font-serif font-bold text-stone-900">{{ data_get($tokenData, 'couple.bride_name') }}</h2>
                        <p class="mt-1 text-xs text-stone-500">{{ data_get($tokenData, 'couple.bride_parents') }}</p>
                    </div>
                @endif
                @if (data_get($tokenData, 'couple.groom_name'))
                    <div class="rounded-2xl border border-amber-200/80 bg-white p-5 shadow-xs">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-amber-700">Mempelai Pria</p>
                        <h2 class="mt-1 text-lg font-serif font-bold text-stone-900">{{ data_get($tokenData, 'couple.groom_name') }}</h2>
                        <p class="mt-1 text-xs text-stone-500">{{ data_get($tokenData, 'couple.groom_parents') }}</p>
                    </div>
                @endif
            </section>
        @endif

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

        <footer class="rounded-2xl bg-[#2c2115] text-amber-100 p-6 text-center space-y-2">
            <p class="text-xs leading-relaxed text-amber-100/80">{{ $closingText }}</p>
            <p class="text-lg font-serif font-bold text-amber-300">{{ $coupleNames }}</p>
        </footer>
    </div>
</div>

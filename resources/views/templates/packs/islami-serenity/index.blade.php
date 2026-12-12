@php
    $coupleNames = data_get($tokenData, 'couple.names', $event?->name ?? 'Undangan Digital');
    $couplePhoto = data_get($tokenData, 'couple.photo');
    $eventTitle = data_get($tokenData, 'event.title', $event?->type?->label() ?? 'Walimatul Ursy');
    $eventLocation = data_get($tokenData, 'event.location', $sessions->first()?->venue_name ?? 'Lokasi Acara');
    $greeting = data_get($tokenData, 'invitation.greeting', "Assalamu'alaikum Warahmatullahi Wabarakatuh.");
    $quoteText = data_get($tokenData, 'content.quote_text');
    $quoteSource = data_get($tokenData, 'content.quote_source');
    $closingText = data_get($tokenData, 'content.closing_text', "Wassalamu'alaikum Warahmatullahi Wabarakatuh.");
    $isDemoMode = $isDemo ?? false;
@endphp

<div class="bg-[#f4f8f5] text-emerald-950">
    {{-- Cover Islami Serenity --}}
    <section class="px-6 py-12 text-center bg-gradient-to-b from-emerald-900 via-emerald-800 to-emerald-950 text-emerald-50">
        <div class="mx-auto max-w-xs rounded-[28px] border border-emerald-300/30 bg-white/5 p-6 backdrop-blur-xs">
            <p class="text-xs font-semibold tracking-wider text-emerald-200">Bismillahirrahmanirrahim</p>
            <p class="mt-1 text-[11px] uppercase tracking-[0.2em] text-emerald-300/80">{{ $eventTitle }}</p>
            @if ($couplePhoto)
                <img src="{{ $couplePhoto }}" alt="{{ $coupleNames }}" class="w-28 h-28 mx-auto mt-4 rounded-full object-cover border-2 border-emerald-200/70 shadow-md" loading="lazy">
            @endif
            <h1 class="mt-4 text-3xl font-serif font-bold text-white">{{ $coupleNames }}</h1>
            <div class="mt-5 pt-4 border-t border-emerald-300/20">
                <p class="text-[11px] text-emerald-200/80">Kepada Yth. Bapak/Ibu/Saudara/i</p>
                <p class="mt-1 text-base font-bold text-white">{{ $guest?->name ?: 'Tamu Undangan' }}</p>
            </div>
            <a href="#invitation-content" class="mt-5 inline-block px-5 py-2.5 rounded-full bg-emerald-200 text-emerald-950 text-xs font-bold hover:bg-white transition">
                Buka Undangan
            </a>
        </div>
    </section>

    <div id="invitation-content" class="px-5 py-8 space-y-7">
        <section class="text-center space-y-4">
            <p class="text-sm leading-relaxed text-emerald-900/80">{{ $greeting }}</p>
            @if ($quoteText)
                <blockquote class="rounded-2xl border border-emerald-200 bg-white p-5 text-center shadow-xs">
                    <p class="text-xs italic leading-relaxed text-emerald-900/80">"{{ $quoteText }}"</p>
                    @if ($quoteSource)
                        <footer class="mt-2 text-[11px] font-bold text-emerald-700">— {{ $quoteSource }}</footer>
                    @endif
                </blockquote>
            @endif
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

        <footer class="rounded-2xl bg-emerald-900 text-emerald-50 p-6 text-center space-y-2">
            <p class="text-xs leading-relaxed text-emerald-100/85">{{ $closingText }}</p>
            <p class="text-lg font-serif font-bold text-emerald-200">{{ $coupleNames }}</p>
        </footer>
    </div>
</div>

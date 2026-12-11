<x-layouts.marketing
    :title="config('app.name') . ' — Platform Undangan Digital SaaS'"
    description="Buat undangan digital elegan dengan manajemen tamu, RSVP, amplop digital, dan QR check-in offline dalam hitungan menit."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-6xl px-4 py-14 sm:py-20 text-center space-y-6">
        <span class="inline-flex rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-800">
            SaaS Undangan Digital Multi-Acara
        </span>
        <h1 class="mx-auto max-w-3xl text-3xl sm:text-5xl font-extrabold tracking-tight text-slate-900">
            Undangan Digital Profesional Siap Sebar dalam 15 Menit
        </h1>
        <p class="mx-auto max-w-2xl text-sm sm:text-base text-slate-600 leading-relaxed">
            Kelola tamu, link personal WhatsApp, RSVP real-time, amplop digital QRIS, hingga QR check-in di lokasi acara meskipun tanpa sinyal.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a
                href="{{ route('register') }}"
                onclick="window.trackMarketingEvent && window.trackMarketingEvent('sign_up_click', { location: 'hero' })"
                class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800 transition"
            >
                Mulai Buat Undangan
            </a>
            <a
                href="{{ route('marketing.templates') }}"
                class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition"
            >
                Lihat Galeri Template
            </a>
        </div>
    </section>

    @if ($templates->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-10 space-y-6">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900">Template Pilihan</h2>
                <a href="{{ route('marketing.templates') }}" class="text-xs font-semibold text-sky-600 hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($templates as $template)
                    <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                        @if ($template->thumbnail_url)
                            <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}" width="400" height="240" loading="lazy" class="h-48 w-full object-cover">
                        @endif
                        <div class="p-4 space-y-2">
                            <p class="font-bold text-slate-900">{{ $template->name }}</p>
                            <p class="text-xs text-slate-500">{{ $template->category ?: 'Umum' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.marketing>

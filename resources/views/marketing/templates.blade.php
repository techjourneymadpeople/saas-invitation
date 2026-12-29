<x-layouts.marketing
    :title="'Galeri Template — ' . config('app.name')"
    description="Jelajahi template undangan digital siap pakai. Lihat demo langsung atau pilih template untuk langsung membuat acara."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-6xl px-4 py-14 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2">
                <h1 class="text-3xl font-extrabold text-slate-900">Galeri Template Undangan</h1>
                <p class="text-sm text-slate-600">Pilih desain terbaik lalu sesuaikan warna, font, dan data acara Anda dengan AI.</p>
            </div>

            <form method="GET" action="{{ route('marketing.templates') }}" class="flex flex-wrap items-center gap-2">
                <select name="category" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kategori Acara</option>
                    @foreach ($categories as $slug => $label)
                        <option value="{{ $slug }}" @selected($category === $slug)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="design_style" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Gaya Desain</option>
                    @foreach ($designStyles as $slug => $label)
                        <option value="{{ $slug }}" @selected(($designStyle ?? '') === $slug)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Filter</button>
            </form>
        </div>

        @if ($templates->isEmpty())
            <p class="text-sm text-slate-500">Belum ada template yang diterbitkan.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($templates as $template)
                    <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden flex flex-col justify-between">
                        <div>
                            @if ($template->thumbnail_url)
                                <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}" width="400" height="240" loading="lazy" class="h-48 w-full object-cover">
                            @else
                                <div class="h-48 w-full bg-slate-100 flex items-center justify-center text-xs text-slate-400">Preview Template</div>
                            @endif
                            <div class="p-4 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="font-bold text-slate-900">{{ $template->name }}</h2>
                                    @if ($template->is_premium)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Premium</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500">
                                    {{ $template->categoryLabel() }}
                                    @if ($template->designStyleLabel())
                                        &bull; {{ $template->designStyleLabel() }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="p-4 pt-0 flex items-center gap-2">
                            <a
                                href="{{ route('marketing.templates.demo', $template->slug) }}"
                                onclick="window.trackMarketingEvent && window.trackMarketingEvent('view_demo', { template: @json($template->slug) })"
                                class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Lihat Demo
                            </a>
                            <form method="POST" action="{{ route('marketing.templates.use', $template->slug) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                    Pakai Template Ini
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.marketing>

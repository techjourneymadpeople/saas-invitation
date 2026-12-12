<x-layouts.marketing
    :title="'Demo Template: ' . $template->name . ' — ' . config('app.name')"
    :description="'Pratinjau langsung template ' . $template->name . ' dengan data contoh.'"
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-4xl px-4 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div>
                <p class="text-xs font-semibold uppercase text-slate-400">Mode Demo (Data Contoh)</p>
                <h1 class="text-lg font-bold text-slate-900">{{ $template->name }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('marketing.templates') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                    Kembali
                </a>
                <form method="POST" action="{{ route('marketing.templates.use', $template->slug) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white">
                        Pakai Template Ini
                    </button>
                </form>
            </div>
        </div>

        <div class="mx-auto max-w-[390px] rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            @foreach ($packCssUrls ?? [] as $cssUrl)
                <link rel="stylesheet" href="{{ $cssUrl }}">
            @endforeach
            @if ($renderedCss !== '')
                <style>{!! $renderedCss !!}</style>
            @endif
            @if (($driver ?? 'html') === 'html_pack')
                <script type="application/json" id="invitation-data">{!! $packJsonData ?? '{}' !!}</script>
            @endif
            <div class="w-full overflow-x-hidden">
                {!! $renderedHtml !!}
            </div>
            @foreach ($packJsUrls ?? [] as $jsUrl)
                <script src="{{ $jsUrl }}" defer></script>
            @endforeach
        </div>
    </section>
</x-layouts.marketing>

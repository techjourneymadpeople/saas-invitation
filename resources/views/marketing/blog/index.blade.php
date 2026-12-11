<x-layouts.marketing
    :title="'Blog & Panduan — ' . config('app.name')"
    description="Artikel, tips acara, dan panduan undangan digital modern."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-6xl px-4 py-14 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2">
                <h1 class="text-3xl font-extrabold text-slate-900">Blog &amp; Inspirasi Acara</h1>
                <p class="text-sm text-slate-600">Panduan persiapan acara dan tips memaksimalkan undangan digital.</p>
            </div>

            @if ($categories->isNotEmpty())
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('marketing.blog') }}" class="rounded-full px-3 py-1 {{ $categorySlug === '' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Semua</a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('marketing.blog', ['category' => $cat->slug]) }}" class="rounded-full px-3 py-1 {{ $categorySlug === $cat->slug ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($articles->isEmpty())
            <p class="text-sm text-slate-500">Belum ada artikel yang diterbitkan.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <article class="rounded-2xl border border-slate-200 bg-white overflow-hidden flex flex-col justify-between">
                        <div>
                            @if ($article->featured_image)
                                <img src="{{ $article->featured_image }}" alt="{{ $article->title }}" width="400" height="220" loading="lazy" class="h-44 w-full object-cover">
                            @endif
                            <div class="p-5 space-y-2">
                                <p class="text-xs font-semibold text-sky-600">{{ $article->category?->name ?? 'Artikel' }}</p>
                                <h2 class="font-bold text-slate-900">
                                    <a href="{{ route('marketing.blog.show', $article->slug) }}" class="hover:text-sky-600">{{ $article->title }}</a>
                                </h2>
                                @if ($article->excerpt)
                                    <p class="text-xs text-slate-600 line-clamp-3">{{ $article->excerpt }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="px-5 pb-4 text-xs text-slate-400">
                            {{ $article->published_at?->format('d M Y') }}
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-4">{{ $articles->links() }}</div>
        @endif
    </section>
</x-layouts.marketing>

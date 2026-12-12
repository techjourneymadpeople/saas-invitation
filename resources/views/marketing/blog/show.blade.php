<x-layouts.marketing
    :title="$article->meta_title ?: $article->title"
    :description="$article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->content), 155))"
    :canonical="$article->canonical_url ?: route('marketing.blog.show', $article->slug)"
    :ogImage="$article->og_image ?: $article->featured_image"
    ogType="article"
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    @push('jsonld')
        @php
            $articleJsonLd = [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $article->title,
                'datePublished' => $article->published_at?->toIso8601String(),
                'dateModified' => $article->updated_at?->toIso8601String(),
                'author' => [
                    '@type' => 'Person',
                    'name' => $article->author?->name ?? config('app.name'),
                ],
                'mainEntityOfPage' => route('marketing.blog.show', $article->slug),
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($articleJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <article class="mx-auto max-w-3xl px-4 py-14 space-y-6">
        <div class="space-y-3">
            <a href="{{ route('marketing.blog') }}" class="text-xs font-semibold text-sky-600 hover:underline">&larr; Kembali ke Blog</a>
            <h1 class="text-3xl font-extrabold text-slate-900">{{ $article->title }}</h1>
            <p class="text-xs text-slate-500">
                {{ $article->category?->name ?? 'Artikel' }} &bull;
                {{ $article->published_at?->format('d M Y') }}
            </p>
        </div>

        @if ($article->featured_image)
            <img src="{{ $article->featured_image }}" alt="{{ $article->title }}" width="800" height="420" loading="lazy" class="w-full rounded-2xl object-cover max-h-96">
        @endif

        <div class="prose prose-slate max-w-none rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-700">
            {!! $sanitizedContent ?? app(\App\Services\TemplateSanitizer::class)->sanitizeHtml((string) $article->content) !!}
        </div>
    </article>
</x-layouts.marketing>

{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ([
        route('home'),
        route('marketing.features'),
        route('marketing.pricing'),
        route('marketing.templates'),
        route('marketing.blog'),
        route('marketing.contact'),
    ] as $staticUrl)
        <url>
            <loc>{{ $staticUrl }}</loc>
            <changefreq>weekly</changefreq>
        </url>
    @endforeach

    @foreach ($templates as $template)
        <url>
            <loc>{{ route('marketing.templates.demo', $template->slug) }}</loc>
            <lastmod>{{ $template->updated_at?->toAtomString() }}</lastmod>
            <changefreq>weekly</changefreq>
        </url>
    @endforeach

    @foreach ($articles as $article)
        <url>
            <loc>{{ route('marketing.blog.show', $article->slug) }}</loc>
            <lastmod>{{ $article->updated_at?->toAtomString() }}</lastmod>
            <changefreq>monthly</changefreq>
        </url>
    @endforeach
</urlset>

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArticleRequest;
use App\Http\Requests\Admin\UpdateArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Services\TemplateSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    /**
     * Display a listing of articles with filters.
     */
    public function index(Request $request): View
    {
        $query = Article::with(['category', 'author'])->latest();

        // Status tab filter
        if ($status = $request->input('status')) {
            if (in_array($status, ['published', 'draft', 'archived'])) {
                $query->where('status', $status);
            }
        }

        // Category filter
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Search title, excerpt, content, tags
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $articles = $query->paginate(10)->withQueryString();
        $categories = Category::active()->ordered()->get();

        // Metrics count
        $counts = [
            'all' => Article::count(),
            'published' => Article::where('status', 'published')->count(),
            'draft' => Article::where('status', 'draft')->count(),
            'archived' => Article::where('status', 'archived')->count(),
        ];

        return view('admin.articles.index', compact('articles', 'categories', 'counts'));
    }

    /**
     * Show the form for creating a new article (Blogspot-style Editor).
     */
    public function create(): View
    {
        $user = auth()->user();
        if (! $user->hasRole('super-admin') && ! $user->can('article-create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat artikel baru.');
        }

        $categories = Category::active()->ordered()->get();

        return view('admin.articles.create', compact('categories'));
    }

    /**
     * Store a newly created article in storage.
     */
    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['user_id'] = $request->user()->id;
        $validated['slug'] = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $validated['content'] = app(TemplateSanitizer::class)->sanitizeHtml((string) $validated['content']);
        $validated['noindex'] = $request->boolean('noindex', false);

        // Parse tags (comma-separated string or array)
        if (! empty($validated['tags'])) {
            if (is_string($validated['tags'])) {
                $tagsArr = array_map('trim', explode(',', $validated['tags']));
                $validated['tags'] = array_values(array_filter($tagsArr));
            }
        } else {
            $validated['tags'] = [];
        }

        // Set published_at if published and not provided
        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        // Default meta title & description if left blank for SEO
        if (empty($validated['meta_title'])) {
            $validated['meta_title'] = $validated['title'];
        }
        if (empty($validated['meta_description']) && ! empty($validated['excerpt'])) {
            $validated['meta_description'] = Str::limit(strip_tags($validated['excerpt']), 160);
        }

        Article::create($validated);

        return redirect()->route('admin.articles.index')->with('success', 'Artikel baru berhasil dibuat dan disimpan.');
    }

    /**
     * Show the form for editing the specified article (Blogspot-style Editor).
     */
    public function edit(Article $article): View
    {
        $user = auth()->user();
        if (! $user->hasRole('super-admin') && ! $user->can('article-update')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit artikel.');
        }

        $categories = Category::active()->ordered()->get();

        return view('admin.articles.edit', compact('article', 'categories'));
    }

    /**
     * Update the specified article in storage.
     */
    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $validated = $request->validated();

        $validated['slug'] = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $validated['content'] = app(TemplateSanitizer::class)->sanitizeHtml((string) $validated['content']);
        $validated['noindex'] = $request->boolean('noindex', false);

        // Parse tags
        if (! empty($validated['tags'])) {
            if (is_string($validated['tags'])) {
                $tagsArr = array_map('trim', explode(',', $validated['tags']));
                $validated['tags'] = array_values(array_filter($tagsArr));
            }
        } else {
            $validated['tags'] = [];
        }

        // Set published_at if publishing for the first time
        if ($validated['status'] === 'published' && empty($article->published_at) && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $article->update($validated);

        return redirect()->route('admin.articles.index')->with('success', 'Artikel "'.$article->title.'" berhasil diperbarui.');
    }

    /**
     * Remove the specified article from storage.
     */
    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('article-delete')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus artikel.');
        }

        $title = $article->title;
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', "Artikel '{$title}' berhasil dihapus.");
    }
}

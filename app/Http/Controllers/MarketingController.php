<?php

namespace App\Http\Controllers;

use App\Enums\TemplateStatus;
use App\Http\Requests\StoreContactLeadRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\Lead;
use App\Models\Menu;
use App\Models\Plan;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use App\Notifications\NewLeadNotification;
use App\Services\InvitationRenderer;
use App\Services\MarketingCacheService;
use App\Services\TemplateSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;

class MarketingController extends Controller
{
    public function __construct(
        protected MarketingCacheService $cacheService,
    ) {}

    public function home(): Response
    {
        $html = Cache::remember($this->cacheService->key('home'), now()->addMinutes(30), function (): string {
            $plans = Plan::active()->orderBy('price')->limit(3)->get();
            $templates = Template::where('status', TemplateStatus::Published)
                ->with('currentVersion')
                ->latest()
                ->limit(3)
                ->get();
            $articles = Article::with('category')
                ->published()
                ->latest('published_at')
                ->limit(3)
                ->get();

            return view('marketing.home', array_merge(
                $this->sharedNavigation(),
                compact('plans', 'templates', 'articles')
            ))->render();
        });

        return response($html);
    }

    public function features(): Response
    {
        $html = Cache::remember($this->cacheService->key('features'), now()->addMinutes(30), function (): string {
            return view('marketing.features', $this->sharedNavigation())->render();
        });

        return response($html);
    }

    public function pricing(): Response
    {
        $html = Cache::remember($this->cacheService->key('pricing'), now()->addMinutes(30), function (): string {
            $plans = Plan::active()->orderBy('price')->get();

            return view('marketing.pricing', array_merge(
                $this->sharedNavigation(),
                compact('plans')
            ))->render();
        });

        return response($html);
    }

    public function templates(Request $request): Response
    {
        $category = trim((string) $request->query('category', ''));
        $designStyle = trim((string) $request->query('design_style', ''));
        $cacheKey = $this->cacheService->key('templates:'.md5($category.'|'.$designStyle));

        $html = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($category, $designStyle): string {
            $query = Template::where('status', TemplateStatus::Published)
                ->whereNotNull('current_version_id')
                ->with('currentVersion')
                ->orderBy('name');

            if ($category !== '') {
                $query->where('category', $category);
            }

            if ($designStyle !== '') {
                $query->where('design_style', $designStyle);
            }

            $templates = $query->get();
            $categories = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
            $designStyles = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);

            return view('marketing.templates', array_merge(
                $this->sharedNavigation(),
                compact('templates', 'categories', 'designStyles', 'category', 'designStyle')
            ))->render();
        });

        return response($html);
    }

    public function demoTemplate(string $slug, InvitationRenderer $renderer): Response
    {
        $template = Template::where('status', TemplateStatus::Published)
            ->with('currentVersion')
            ->where('slug', $slug)
            ->firstOrFail();

        $version = $template->currentVersion;
        if (! $version) {
            abort(404);
        }

        // Data contoh statis khusus demo (tanpa menyentuh data tamu atau tenant nyata)
        $sampleData = [
            'couple' => [
                'names' => 'Rina & Budi',
                'photo' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80',
            ],
            'event' => [
                'title' => 'Walimatul Ursy',
                'starts_at' => now()->addDays(14)->toIso8601String(),
                'location' => 'Gedung Nusantara, Jakarta',
            ],
            'invitation' => [
                'greeting' => 'Dengan memohon rahmat Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada hari bahagia kami.',
            ],
            'guest' => [
                'name' => 'Tamu Undangan (Demo)',
            ],
        ];

        $projectData = is_array($version->project_data) ? $version->project_data : [];
        if (! empty($projectData['sample']) && is_array($projectData['sample'])) {
            $sampleData = array_replace_recursive($sampleData, $projectData['sample']);
        }

        $rendered = $renderer->renderPackDemo($version, $sampleData);

        return response()->view('marketing.demo', array_merge(
            $this->sharedNavigation(),
            [
                'template' => $template,
                'driver' => $rendered['driver'],
                'packCssUrls' => $rendered['pack_css_urls'],
                'packJsUrls' => $rendered['pack_js_urls'],
                'packJsonData' => $rendered['json_data'],
                'renderedHtml' => $rendered['html'],
                'renderedCss' => $rendered['css'],
                'sampleData' => $sampleData,
            ]
        ));
    }

    public function useTemplate(Request $request, string $slug): RedirectResponse
    {
        $template = Template::where('status', TemplateStatus::Published)
            ->whereNotNull('current_version_id')
            ->where('slug', $slug)
            ->firstOrFail();

        $request->session()->put('selected_template_id', $template->id);

        if ($request->user()) {
            return redirect()
                ->route('app.events.create')
                ->with('success', "Template '{$template->name}' dipilih. Lanjutkan membuat acara Anda.");
        }

        return redirect()
            ->route('register')
            ->with('info', "Daftar akun untuk langsung menggunakan template '{$template->name}'.");
    }

    public function blog(Request $request): Response
    {
        $categorySlug = trim((string) $request->query('category', ''));
        $page = max(1, (int) $request->query('page', 1));
        $cacheKey = $this->cacheService->key("blog:{$categorySlug}:p{$page}");

        $html = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($categorySlug): string {
            $query = Article::with(['category', 'author'])
                ->published()
                ->latest('published_at');

            if ($categorySlug !== '') {
                $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
            }

            $articles = $query->paginate(9)->withQueryString();
            $categories = Category::where('is_active', true)->orderBy('name')->get();

            return view('marketing.blog.index', array_merge(
                $this->sharedNavigation(),
                compact('articles', 'categories', 'categorySlug')
            ))->render();
        });

        return response($html);
    }

    public function blogShow(string $slug): Response
    {
        $cacheKey = $this->cacheService->key("blog:post:{$slug}");

        $html = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($slug): string {
            $article = Article::with(['category', 'author'])
                ->published()
                ->where('slug', $slug)
                ->firstOrFail();

            $sanitizedContent = app(TemplateSanitizer::class)->sanitizeHtml((string) $article->content);

            return view('marketing.blog.show', array_merge(
                $this->sharedNavigation(),
                compact('article', 'sanitizedContent')
            ))->render();
        });

        return response($html);
    }

    public function contact(): Response
    {
        return response()->view('marketing.contact', $this->sharedNavigation());
    }

    public function submitContact(StoreContactLeadRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $lead = Lead::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'source' => 'marketing_contact',
            'status' => 'new',
        ]);

        // Kirim notifikasi ke admin platform (konteks global team_id = 0)
        $registrar = app(PermissionRegistrar::class);
        $previousTeam = $registrar->getPermissionsTeamId();
        if (config('permission.teams')) {
            $registrar->setPermissionsTeamId(0);
        }
        $admins = User::role(['super-admin', 'admin'])->get();
        if (config('permission.teams')) {
            $registrar->setPermissionsTeamId($previousTeam);
        }

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new NewLeadNotification($lead));
        }

        return back()->with('success', 'Terima kasih! Pesan konsultasi Anda telah kami terima dan tim kami akan segera menghubungi Anda.');
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember($this->cacheService->key('sitemap'), now()->addMinutes(30), function (): string {
            $articles = Article::published()
                ->latest('updated_at')
                ->get(['slug', 'updated_at']);

            $templates = Template::where('status', TemplateStatus::Published)
                ->latest('updated_at')
                ->get(['slug', 'updated_at']);

            return view('marketing.sitemap', compact('articles', 'templates'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $content = "User-agent: *\nDisallow: /admin\nDisallow: /app\nSitemap: ".url('/sitemap.xml')."\n";

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * @return array{headerMenus: Collection, footerMenus: Collection}
     */
    protected function sharedNavigation(): array
    {
        $headerMenus = Menu::where('section', 'marketing_header')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        $footerMenus = Menu::where('section', 'marketing_footer')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return compact('headerMenus', 'footerMenus');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TemplateStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Http\Requests\Admin\UploadTemplatePackRequest;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Services\InvitationRenderer;
use App\Services\TemplatePackArchiveService;
use App\Services\TemplatePackSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Template::class);

        $query = Template::with(['latestVersion', 'currentVersion', 'creator'])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($designStyle = $request->input('design_style')) {
            $query->where('design_style', $designStyle);
        }

        $templates = $query->paginate(15)->withQueryString();
        $statusOptions = TemplateStatus::options();
        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
        $styleOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);

        return view('admin.templates.index', compact('templates', 'statusOptions', 'categoryOptions', 'styleOptions'));
    }

    public function aiPrompt(Request $request): View
    {
        abort_unless($request->user()?->hasRole('super-admin'), 403);

        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
        $styleOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);

        return view('admin.templates.ai-prompt', compact('categoryOptions', 'styleOptions'));
    }

    public function store(StoreTemplateRequest $request): RedirectResponse
    {
        Gate::authorize('create', Template::class);

        $data = $request->validated();
        $slug = ! empty($data['slug'])
            ? $data['slug']
            : $this->generateUniqueSlug($data['name']);

        $template = DB::transaction(function () use ($data, $slug, $request): Template {
            $template = Template::create([
                'name' => $data['name'],
                'slug' => $slug,
                'category' => $data['category'] ?? 'wedding',
                'design_style' => $data['design_style'] ?? null,
                'thumbnail_url' => $data['thumbnail_url'] ?? null,
                'is_premium' => (bool) ($data['is_premium'] ?? false),
                'status' => TemplateStatus::Draft,
                'created_by' => $request->user()?->id,
            ]);

            $version = $template->versions()->create([
                'version' => 1,
                'project_data' => [
                    'pages' => [
                        [
                            'component' => '<section class="invite-section" style="padding: 32px 20px; text-align: center;"><h1>Undangan Digital</h1><p>Mulai susun desain undangan di sini.</p></section>',
                        ],
                    ],
                ],
            ]);

            $template->forceFill(['current_version_id' => $version->id])->save();

            return $template;
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', "Template '{$template->name}' berhasil dibuat.");
    }

    public function uploadPack(
        UploadTemplatePackRequest $request,
        TemplatePackArchiveService $archiveService,
    ): RedirectResponse {
        Gate::authorize('create', Template::class);

        $version = $archiveService->importFromZip(
            $request->file('pack_zip'),
            $request->user()?->id,
            false
        );

        return redirect()
            ->route('admin.templates.edit', $version->template)
            ->with('success', "Template pack '{$version->template->name}' (v{$version->version}) berhasil diunggah dengan status Draft.");
    }

    public function preview(Request $request, Template $template, InvitationRenderer $renderer): View
    {
        Gate::authorize('view', $template);

        $version = $template->latestVersion()->first() ?? $template->currentVersion;
        if (! $version) {
            abort(404);
        }

        $width = in_array((int) $request->input('width', 390), [360, 390], true)
            ? (int) $request->input('width', 390)
            : 390;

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
                'name' => 'Tamu Undangan (Pratinjau)',
            ],
        ];

        $projectData = is_array($version->project_data) ? $version->project_data : [];
        if (! empty($projectData['sample']) && is_array($projectData['sample'])) {
            $sampleData = array_replace_recursive($sampleData, $projectData['sample']);
        }

        $rendered = $renderer->renderPackDemo($version, $sampleData);

        $sampleSessions = collect([
            (object) [
                'title' => 'Akad Nikah',
                'starts_at' => now()->addDays(14)->setTime(8, 0),
                'venue_name' => 'Masjid Agung Nusantara',
                'address' => 'Jl. Sudirman No. 1, Jakarta',
                'lat' => -6.2088,
                'lng' => 106.8456,
                'livestream_url' => null,
            ],
        ]);

        return view('admin.templates.preview', [
            'template' => $template,
            'version' => $version,
            'width' => $width,
            'driver' => $rendered['driver'],
            'packCssUrls' => $rendered['pack_css_urls'],
            'packJsUrls' => $rendered['pack_js_urls'],
            'packJsonData' => $rendered['json_data'],
            'renderedHtml' => $rendered['html'],
            'renderedCss' => $rendered['css'],
            'sampleData' => $sampleData,
            'sampleSessions' => $sampleSessions,
            'sampleGallery' => [],
        ]);
    }

    public function syncPacks(TemplatePackSyncService $syncService): RedirectResponse
    {
        Gate::authorize('create', Template::class);

        $result = $syncService->sync();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', "Sinkronisasi selesai: {$result['synced']} template pack ({$result['created']} baru, {$result['updated']} diperbarui).");
    }

    public function edit(Template $template): View
    {
        Gate::authorize('update', $template);

        $template->load(['versions', 'currentVersion']);
        $statusOptions = TemplateStatus::options();
        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
        $styleOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);

        return view('admin.templates.edit', compact('template', 'statusOptions', 'categoryOptions', 'styleOptions'));
    }

    public function update(UpdateTemplateRequest $request, Template $template): RedirectResponse
    {
        Gate::authorize('update', $template);

        $data = $request->validated();
        $data['is_premium'] = (bool) ($data['is_premium'] ?? false);

        $template->update($data);

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', "Template '{$template->name}' berhasil diperbarui.");
    }

    public function publish(Template $template): RedirectResponse
    {
        Gate::authorize('update', $template);

        DB::transaction(function () use ($template): void {
            $version = $template->latestVersion()->first();
            if ($version && $version->published_at === null) {
                $version->forceFill(['published_at' => now()])->save();
            }

            $template->forceFill([
                'status' => TemplateStatus::Published,
                'current_version_id' => $version?->id ?? $template->current_version_id,
            ])->save();
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', "Template '{$template->name}' berhasil diterbitkan.");
    }

    public function archive(Template $template): RedirectResponse
    {
        Gate::authorize('update', $template);

        $template->forceFill(['status' => TemplateStatus::Archived])->save();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', "Template '{$template->name}' berhasil diarsipkan.");
    }

    public function destroy(Template $template): RedirectResponse
    {
        Gate::authorize('delete', $template);

        $name = $template->name;
        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', "Template '{$name}' berhasil dihapus.");
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'template';
        $slug = $base;

        while (Template::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}

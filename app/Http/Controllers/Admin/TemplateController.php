<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TemplateStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Models\Template;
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

        $templates = $query->paginate(15)->withQueryString();
        $statusOptions = TemplateStatus::options();

        return view('admin.templates.index', compact('templates', 'statusOptions'));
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

        $targetRoute = config('templates.enable_builder')
            ? 'admin.templates.builder'
            : 'admin.templates.edit';

        return redirect()
            ->route($targetRoute, $template)
            ->with('success', "Template '{$template->name}' berhasil dibuat.");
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

        return view('admin.templates.edit', compact('template', 'statusOptions'));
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

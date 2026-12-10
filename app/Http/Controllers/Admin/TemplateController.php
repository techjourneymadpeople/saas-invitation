<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TemplateStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Models\Template;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Template::class);

        $templates = Template::with(['latestVersion', 'creator'])
            ->latest()
            ->paginate(15);

        return view('admin.templates.index', compact('templates'));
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
            ->route('admin.templates.builder', $template)
            ->with('success', "Template '{$template->name}' berhasil dibuat.");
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

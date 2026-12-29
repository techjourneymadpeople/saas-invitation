<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TemplateStatus;
use App\Exceptions\AiProviderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviseTemplateWithAiRequest;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Models\AiProvider;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\TemplateVersion;
use App\Services\AiTemplateService;
use App\Services\HtmlSanitizer;
use App\Services\InvitationRenderer;
use App\Services\TokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Template::query()->with(['currentVersion', 'creator']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        if ($category = trim((string) $request->query('category', ''))) {
            $query->where('category', $category);
        }

        $templates = $query->latest()->paginate(12)->withQueryString();
        $statusOptions = TemplateStatus::options();
        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);

        return view('admin.templates.index', compact('templates', 'statusOptions', 'categoryOptions'));
    }

    public function create(): View
    {
        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
        $styleOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);
        $blocks = AiTemplateService::AVAILABLE_BLOCKS;
        $aiProviders = AiProvider::query()->where('is_active', true)->orderByDesc('is_default')->get(['id', 'name', 'driver', 'model', 'is_default']);

        return view('admin.templates.create', compact('categoryOptions', 'styleOptions', 'blocks', 'aiProviders'));
    }

    public function store(StoreTemplateRequest $request, AiTemplateService $aiService): RedirectResponse
    {
        $data = $request->validated();
        $slug = ! empty($data['slug'])
            ? Str::slug($data['slug'])
            : $this->generateUniqueSlug($data['name']);

        $supports = $data['supports'] ?? array_keys(AiTemplateService::AVAILABLE_BLOCKS);
        $generateWithAi = (bool) ($data['generate_with_ai'] ?? true);

        $html = '<div class="tpl-wrapper"><h1>{{event.title}}</h1><p>{{couple.names}}</p><p>Kepada: {{guest.name}}</p><div data-block="rsvp"></div></div>';
        $css = '.tpl-wrapper { max-width: 480px; margin: 0 auto; padding: 24px; font-family: sans-serif; }';
        $fields = [
            ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'Undangan Spesial'],
            ['key' => 'couple.names', 'label' => 'Nama Tuan Rumah / Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
        ];
        $sample = [
            'event' => ['title' => 'Undangan Spesial'],
            'couple' => ['names' => 'Rina & Budi'],
            'guest' => ['name' => 'Tamu Undangan (Demo)'],
        ];
        $chatHistory = [];

        if ($generateWithAi) {
            try {
                $generated = $aiService->generateMasterTemplate($data, $request->integer('ai_provider_id') ?: null);
                $html = $generated['html'];
                $css = $generated['css'];
                $fields = $generated['fields'];
                $sample = $generated['sample'];
                $chatHistory = [
                    ['role' => 'user', 'content' => trim((string) ($data['prompt'] ?? "Buat template {$data['name']}"))],
                    ['role' => 'assistant', 'content' => $generated['assistant_message']],
                ];
            } catch (AiProviderException|\Throwable $e) {
                return back()
                    ->withInput()
                    ->with('error', "Gagal generate template dengan AI: {$e->getMessage()}");
            }
        }

        $template = DB::transaction(function () use ($request, $data, $slug, $supports, $html, $css, $fields, $sample, $chatHistory): Template {
            $template = Template::create([
                'name' => $data['name'],
                'slug' => $slug,
                'category' => $data['category'],
                'design_style' => $data['design_style'] ?? null,
                'thumbnail_url' => $data['thumbnail_url'] ?? null,
                'is_premium' => (bool) ($data['is_premium'] ?? false),
                'status' => TemplateStatus::Draft,
                'created_by' => $request->user()?->id,
            ]);

            $version = $template->versions()->create([
                'version' => 1,
                'project_data' => [
                    'blueprint' => [
                        'palette' => $data['palette'] ?? '',
                        'font_pairing' => $data['font_pairing'] ?? '',
                        'prompt' => $data['prompt'] ?? '',
                    ],
                    'supports' => $supports,
                    'sample' => $sample,
                    'chat_history' => $chatHistory,
                ],
                'html' => $html,
                'css' => $css,
                'fields' => $fields,
            ]);

            $template->forceFill(['current_version_id' => $version->id])->save();

            return $template;
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', "Master Template '{$template->name}' berhasil dibuat. Silakan tinjau preview atau revisi lewat chat AI.");
    }

    public function edit(Template $template): View
    {
        $template->load(['versions', 'currentVersion']);
        $activeVersion = $this->resolveWorkingVersion($template);

        $categoryOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);
        $styleOptions = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);
        $aiProviders = AiProvider::query()->where('is_active', true)->orderByDesc('is_default')->get(['id', 'name', 'driver', 'model', 'is_default']);

        return view('admin.templates.edit', compact(
            'template',
            'activeVersion',
            'categoryOptions',
            'styleOptions',
            'aiProviders'
        ));
    }

    public function update(
        UpdateTemplateRequest $request,
        Template $template,
        HtmlSanitizer $sanitizer,
        TokenService $tokenService,
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($template, $data, $sanitizer, $tokenService): void {
            $template->update([
                'name' => $data['name'],
                'category' => $data['category'],
                'design_style' => $data['design_style'] ?? null,
                'thumbnail_url' => $data['thumbnail_url'] ?: null,
                'is_premium' => (bool) ($data['is_premium'] ?? false),
            ]);

            if (array_key_exists('html', $data) || array_key_exists('css', $data)) {
                $working = $this->resolveEditableVersion($template);
                $cleanHtml = $sanitizer->sanitizeHtml((string) ($data['html'] ?? $working->html ?? ''));
                $cleanCss = $sanitizer->sanitizeCss((string) ($data['css'] ?? $working->css ?? ''));

                $working->update([
                    'html' => $cleanHtml,
                    'css' => $cleanCss,
                    'fields' => $this->syncFieldsFromHtml($working->fields ?? [], $tokenService->extractTokens($cleanHtml)),
                ]);
            }
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', 'Perubahan Master Template berhasil disimpan.');
    }

    public function reviseWithAi(
        ReviseTemplateWithAiRequest $request,
        Template $template,
        AiTemplateService $aiService,
    ): RedirectResponse {
        $data = $request->validated();
        $sourceVersion = $this->resolveWorkingVersion($template);

        try {
            $revised = $aiService->reviseMasterTemplate(
                $sourceVersion,
                $data['instruction'],
                $request->integer('ai_provider_id') ?: null
            );
        } catch (AiProviderException|\Throwable $e) {
            return back()->with('error', "Revisi AI gagal: {$e->getMessage()}");
        }

        DB::transaction(function () use ($template, $data, $revised): void {
            $working = $this->resolveEditableVersion($template);
            $projectData = is_array($working->project_data) ? $working->project_data : [];
            $history = (array) ($projectData['chat_history'] ?? []);
            $history[] = ['role' => 'user', 'content' => $data['instruction']];
            $history[] = ['role' => 'assistant', 'content' => $revised['assistant_message']];

            $projectData['sample'] = $revised['sample'];
            $projectData['chat_history'] = array_slice($history, -20);

            $working->update([
                'html' => $revised['html'],
                'css' => $revised['css'],
                'fields' => $revised['fields'],
                'project_data' => $projectData,
            ]);
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', 'Desain Master Template berhasil direvisi oleh AI.');
    }

    public function preview(Request $request, Template $template, InvitationRenderer $renderer): View
    {
        $version = $this->resolveWorkingVersion($template);
        $rendered = $renderer->renderTemplateVersionPreview($version);

        return view('admin.templates.preview', [
            'template' => $template,
            'version' => $version,
            'renderedHtml' => $rendered['html'],
            'renderedCss' => $rendered['css'],
            'embed' => $request->boolean('embed', false),
        ]);
    }

    public function publish(Template $template): RedirectResponse
    {
        $working = $this->resolveWorkingVersion($template);

        DB::transaction(function () use ($template, $working): void {
            if ($working->published_at === null) {
                $working->update(['published_at' => now()]);
            }

            $template->update([
                'status' => TemplateStatus::Published,
                'current_version_id' => $working->id,
            ]);
        });

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', "Master Template '{$template->name}' (v{$working->version}) berhasil diterbitkan ke galeri.");
    }

    public function archive(Template $template): RedirectResponse
    {
        $template->update(['status' => TemplateStatus::Archived]);

        return redirect()
            ->route('admin.templates.index')
            ->with('success', "Template '{$template->name}' diarsipkan.");
    }

    public function destroy(Template $template): RedirectResponse
    {
        $name = $template->name;
        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', "Template '{$name}' berhasil dihapus.");
    }

    protected function resolveWorkingVersion(Template $template): TemplateVersion
    {
        $latest = $template->versions()->orderByDesc('version')->first();
        if ($latest) {
            return $latest;
        }

        return $template->versions()->create([
            'version' => 1,
            'project_data' => ['supports' => [], 'sample' => [], 'chat_history' => []],
            'html' => '',
            'css' => '',
            'fields' => [],
        ]);
    }

    /**
     * Jika versi terbaru sudah diterbitkan, buat versi baru untuk menjaga undangan yang sudah terbit tetap stabil.
     */
    protected function resolveEditableVersion(Template $template): TemplateVersion
    {
        $latest = $this->resolveWorkingVersion($template);

        if ($latest->published_at === null) {
            return $latest;
        }

        $nextVersion = $template->versions()->create([
            'version' => $latest->version + 1,
            'project_data' => $latest->project_data,
            'html' => $latest->html,
            'css' => $latest->css,
            'fields' => $latest->fields,
            'published_at' => null,
        ]);

        $template->forceFill(['current_version_id' => $nextVersion->id])->save();

        return $nextVersion;
    }

    /**
     * @param  array<int, mixed>  $existingFields
     * @param  list<string>  $tokens
     * @return list<array<string, mixed>>
     */
    protected function syncFieldsFromHtml(array $existingFields, array $tokens): array
    {
        $byKey = [];
        foreach ($existingFields as $f) {
            if (is_array($f) && ! empty($f['key'])) {
                $byKey[$f['key']] = $f;
            }
        }

        foreach ($tokens as $token) {
            if (str_starts_with($token, 'guest.') || isset($byKey[$token])) {
                continue;
            }

            $byKey[$token] = [
                'key' => $token,
                'label' => ucwords(str_replace(['.', '_'], ' ', $token)),
                'type' => str_contains($token, 'photo') || str_contains($token, 'image') ? 'image' : 'text',
                'required' => false,
                'default' => '',
            ];
        }

        return array_values($byKey);
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'template';
        $slug = $base;
        $i = 2;

        while (Template::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTemplateProjectRequest;
use App\Models\MediaFile;
use App\Models\Template;
use App\Services\MediaService;
use App\Services\TemplateSanitizer;
use App\Services\TemplateTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TemplateBuilderController extends Controller
{
    /**
     * Tampilkan halaman builder GrapesJS untuk template tertentu.
     */
    public function show(Template $template): View
    {
        Gate::authorize('builder', $template);

        $version = $template->latestVersion()->first();

        return view('admin.templates.builder', [
            'template' => $template,
            'version' => $version,
        ]);
    }

    /**
     * Muat project_data GrapesJS (Storage Manager remote load).
     */
    public function load(Template $template): JsonResponse
    {
        Gate::authorize('builder', $template);

        $version = $template->latestVersion()->first() ?? $template->currentVersion;

        return response()->json([
            'data' => $version?->project_data ?? new \stdClass,
            'version' => $version?->version ?? 1,
        ]);
    }

    /**
     * Simpan project_data GrapesJS (Storage Manager remote store).
     */
    public function save(
        SaveTemplateProjectRequest $request,
        Template $template,
        TemplateSanitizer $sanitizer,
        TemplateTokenService $tokenService,
    ): JsonResponse {
        Gate::authorize('builder', $template);

        $validated = $request->validated();
        $projectData = $validated['data'];
        $sanitizedHtml = array_key_exists('html', $validated)
            ? $sanitizer->sanitizeHtml($validated['html'])
            : null;
        $sanitizedCss = array_key_exists('css', $validated)
            ? $sanitizer->sanitizeCss($validated['css'])
            : null;
        $extractedFields = $tokenService->extractFields($sanitizedHtml, $projectData);

        $version = DB::transaction(function () use ($template, $projectData, $sanitizedHtml, $sanitizedCss, $extractedFields) {
            $latest = $template->latestVersion()->first();

            // Template yang sudah terbit tidak diubah di tempat: buat versi draf baru
            if (! $latest || $latest->published_at !== null) {
                $nextVersionNumber = ($latest?->version ?? 0) + 1;
                $version = $template->versions()->create([
                    'version' => $nextVersionNumber,
                    'project_data' => $projectData,
                    'html' => $sanitizedHtml,
                    'css' => $sanitizedCss,
                    'fields' => $extractedFields,
                ]);
            } else {
                $latest->update([
                    'project_data' => $projectData,
                    'html' => $sanitizedHtml ?? $latest->html,
                    'css' => $sanitizedCss ?? $latest->css,
                    'fields' => $extractedFields,
                ]);
                $version = $latest;
            }

            $template->forceFill(['current_version_id' => $version->id])->save();

            return $version;
        });

        return response()->json([
            'status' => 'ok',
            'version' => $version->version,
            'fields' => $version->fields,
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Daftar aset platform (tenant_id = null) untuk Asset Manager GrapesJS.
     */
    public function assets(): JsonResponse
    {
        // Admin platform mengambil aset platform (tenant_id = null) terlepas dari scope tenant
        $assets = MediaFile::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->where('mime_type', 'like', 'image/%')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (MediaFile $media) => [
                'src' => $media->url,
                'name' => $media->name,
                'type' => 'image',
                'width' => $media->width,
                'height' => $media->height,
            ])
            ->values();

        return response()->json([
            'data' => $assets,
        ]);
    }

    /**
     * Unggah aset platform (tenant_id = null) lewat MediaService (WebP, R2/public) untuk GrapesJS.
     */
    public function uploadAsset(Request $request, MediaService $mediaService): JsonResponse
    {
        $request->validate([
            'files' => ['required'],
            'files.*' => ['file', 'max:10240'],
        ]);

        $files = $request->file('files');
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $uploaded = [];
        foreach ($files as $file) {
            try {
                $media = $mediaService->processAndStore(
                    $file,
                    $request->user()?->id,
                    null,
                    'platform_template'
                );

                // Pastikan aset platform memiliki tenant_id = null
                if ($media->tenant_id !== null) {
                    $media->forceFill(['tenant_id' => null])->save();
                }

                $uploaded[] = [
                    'src' => $media->url,
                    'name' => $media->name,
                    'type' => 'image',
                    'width' => $media->width,
                    'height' => $media->height,
                ];
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        return response()->json([
            'data' => $uploaded,
        ], 201);
    }
}

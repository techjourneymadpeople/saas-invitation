<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTemplateProjectRequest;
use App\Models\Template;
use Illuminate\Http\JsonResponse;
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
    public function save(SaveTemplateProjectRequest $request, Template $template): JsonResponse
    {
        Gate::authorize('builder', $template);

        $validated = $request->validated();
        $projectData = $validated['data'];

        $version = DB::transaction(function () use ($template, $projectData, $validated) {
            $latest = $template->latestVersion()->first();

            // Template yang sudah terbit tidak diubah di tempat: buat versi draf baru
            if (! $latest || $latest->published_at !== null) {
                $nextVersionNumber = ($latest?->version ?? 0) + 1;
                $version = $template->versions()->create([
                    'version' => $nextVersionNumber,
                    'project_data' => $projectData,
                    'html' => $validated['html'] ?? null,
                    'css' => $validated['css'] ?? null,
                    'fields' => $validated['fields'] ?? null,
                ]);
            } else {
                $latest->update([
                    'project_data' => $projectData,
                    'html' => $validated['html'] ?? $latest->html,
                    'css' => $validated['css'] ?? $latest->css,
                    'fields' => $validated['fields'] ?? $latest->fields,
                ]);
                $version = $latest;
            }

            $template->forceFill(['current_version_id' => $version->id])->save();

            return $version;
        });

        return response()->json([
            'status' => 'ok',
            'version' => $version->version,
            'saved_at' => now()->toIso8601String(),
        ]);
    }
}

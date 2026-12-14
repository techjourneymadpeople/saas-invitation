<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateCategoryRequest;
use App\Http\Requests\Admin\UpdateTemplateCategoryRequest;
use App\Models\TemplateCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateCategoryController extends Controller
{
    public function index(): View
    {
        $eventCategories = TemplateCategory::query()
            ->where('group', TemplateCategory::GROUP_EVENT)
            ->ordered()
            ->get();

        $designStyles = TemplateCategory::query()
            ->where('group', TemplateCategory::GROUP_STYLE)
            ->ordered()
            ->get();

        return view('admin.template-categories.index', compact('eventCategories', 'designStyles'));
    }

    public function store(StoreTemplateCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slug = ! empty($data['slug'])
            ? Str::slug($data['slug'])
            : Str::slug($data['name']);

        TemplateCategory::create([
            'group' => $data['group'],
            'name' => $data['name'],
            'slug' => $slug,
            'sort' => (int) ($data['sort'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.template-categories.index')
            ->with('success', "Kategori '{$data['name']}' berhasil ditambahkan.");
    }

    public function update(UpdateTemplateCategoryRequest $request, TemplateCategory $templateCategory): RedirectResponse
    {
        $data = $request->validated();

        $templateCategory->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug']),
            'sort' => (int) ($data['sort'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.template-categories.index')
            ->with('success', "Kategori '{$templateCategory->name}' berhasil diperbarui.");
    }

    public function destroy(TemplateCategory $templateCategory): RedirectResponse
    {
        $name = $templateCategory->name;
        $templateCategory->delete();

        return redirect()
            ->route('admin.template-categories.index')
            ->with('success', "Kategori '{$name}' berhasil dihapus.");
    }
}

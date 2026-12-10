<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMenuRequest;
use App\Http\Requests\Admin\UpdateMenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class MenuController extends Controller
{
    /**
     * Display a listing of menus.
     */
    public function index(): View
    {
        $menus = Menu::with(['children' => fn ($q) => $q->orderBy('order')])
            ->root()
            ->orderBy('order')
            ->get();

        $groupedMenus = $menus->groupBy(fn ($item) => $item->section ?: 'Tanpa Bagian');

        return view('admin.menus.index', compact('groupedMenus'));
    }

    /**
     * Show the form for creating a new menu.
     */
    public function create(): View
    {
        $parentMenus = Menu::root()->orderBy('title')->get();

        // Get permissions that are NOT currently used by any menu
        $usedPermissions = Menu::whereNotNull('permission')->pluck('permission')->toArray();
        $availablePermissions = Permission::whereNotIn('name', $usedPermissions)
            ->orderBy('name')
            ->get();

        $existingSections = Menu::whereNotNull('section')
            ->where('section', '!=', '')
            ->distinct()
            ->pluck('section');

        return view('admin.menus.create', compact('parentMenus', 'availablePermissions', 'existingSections'));
    }

    /**
     * Store a newly created menu in storage.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $menu = Menu::create($data);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$menu->title}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified menu.
     */
    public function edit(Menu $menu): View
    {
        $parentMenus = Menu::root()
            ->where('id', '!=', $menu->id)
            ->orderBy('title')
            ->get();

        // Get permissions that are NOT used by OTHER menus
        $usedPermissions = Menu::where('id', '!=', $menu->id)
            ->whereNotNull('permission')
            ->pluck('permission')
            ->toArray();

        $availablePermissions = Permission::whereNotIn('name', $usedPermissions)
            ->orderBy('name')
            ->get();

        // Ensure current menu's permission is always included in the choices
        if (! empty($menu->permission) && ! $availablePermissions->contains('name', $menu->permission)) {
            $currentPerm = Permission::where('name', $menu->permission)->first();
            if ($currentPerm) {
                $availablePermissions->push($currentPerm);
                $availablePermissions = $availablePermissions->sortBy('name')->values();
            }
        }

        $existingSections = Menu::whereNotNull('section')
            ->where('section', '!=', '')
            ->distinct()
            ->pluck('section');

        return view('admin.menus.edit', compact('menu', 'parentMenus', 'availablePermissions', 'existingSections'));
    }

    /**
     * Update the specified menu in storage.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $menu->update($data);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$menu->title}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified menu from storage.
     */
    public function destroy(Request $request, Menu $menu): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('menu-delete') && ! $user->can('manage-menus')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus menu navigasi.');
        }

        $title = $menu->title;
        $menu->delete();

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$title}\" berhasil dihapus.");
    }
}

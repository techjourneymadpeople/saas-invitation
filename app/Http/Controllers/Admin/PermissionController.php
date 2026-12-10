<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\UpdatePermissionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    /**
     * Display a listing of permissions.
     */
    public function index(Request $request): View
    {
        $query = Permission::with('roles')->withCount('roles');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $permissions = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.permissions.index', compact('permissions'));
    }

    /**
     * Show the form for creating a new permission.
     */
    public function create(): View
    {
        return view('admin.permissions.create');
    }

    /**
     * Store a newly created permission in storage.
     */
    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $permissionName = Str::slug($request->name);

        $permission = Permission::create([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('permissions')
            ->causedBy(auth()->user())
            ->performedOn($permission)
            ->event('created')
            ->withProperties(['name' => $permission->name])
            ->log("Hak akses baru '{$permission->name}' berhasil ditambahkan");

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Hak akses \"{$permission->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified permission.
     */
    public function edit(Permission $permission): View
    {
        return view('admin.permissions.edit', compact('permission'));
    }

    /**
     * Update the specified permission in storage.
     */
    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $oldName = $permission->name;
        $newName = Str::slug($request->name);

        $permission->update([
            'name' => $newName,
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('permissions')
            ->causedBy(auth()->user())
            ->performedOn($permission)
            ->event('updated')
            ->withProperties(['old_name' => $oldName, 'new_name' => $newName])
            ->log("Hak akses '{$oldName}' diubah menjadi '{$newName}'");

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Hak akses \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    /**
     * Remove the specified permission from storage.
     */
    public function destroy(Request $request, Permission $permission): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('permission-delete') && ! $user->can('role-delete')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus hak akses (permission).');
        }

        // Protect core permissions
        $corePermissions = [
            'dashboard-access', 'user-access', 'user-create', 'user-update', 'user-delete',
            'role-access', 'permission-access', 'setting-access', 'backup-access',
        ];

        if (in_array($permission->name, $corePermissions)) {
            return redirect()
                ->route('admin.permissions.index')
                ->with('error', "Hak akses '{$permission->name}' merupakan izin inti sistem dan tidak dapat dihapus.");
        }

        $permissionName = $permission->name;
        $permission->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('permissions')
            ->causedBy(auth()->user())
            ->event('deleted')
            ->withProperties(['name' => $permissionName])
            ->log("Hak akses '{$permissionName}' telah dihapus");

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Hak akses \"{$permissionName}\" berhasil dihapus.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * Display a listing of roles.
     */
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])
            ->orderByRaw("CASE WHEN name = 'super-admin' THEN 1 WHEN name = 'admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): View
    {
        $groupedPermissions = $this->getGroupedPermissions();

        return view('admin.roles.create', compact('groupedPermissions'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => Str::slug($request->name),
            'guard_name' => 'web',
        ]);

        if ($request->filled('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('roles')
            ->causedBy(auth()->user())
            ->performedOn($role)
            ->event('created')
            ->withProperties(['name' => $role->name, 'permissions' => $request->input('permissions', [])])
            ->log("Peran baru '{$role->name}' berhasil dibuat");

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Peran \"{$role->name}\" berhasil dibuat.");
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): View
    {
        $groupedPermissions = $this->getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('admin.roles.edit', compact('role', 'groupedPermissions', 'rolePermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        // Protect super-admin name from being changed
        if ($role->name !== 'super-admin') {
            $role->name = Str::slug($request->name);
            $role->save();
        }

        // Sync permissions
        $role->syncPermissions($request->input('permissions', []));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('roles')
            ->causedBy(auth()->user())
            ->performedOn($role)
            ->event('updated')
            ->withProperties(['name' => $role->name, 'permissions' => $request->input('permissions', [])])
            ->log("Peran '{$role->name}' dan hak aksesnya berhasil diperbarui");

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Peran \"{$role->name}\" dan hak aksesnya berhasil diperbarui.");
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        // Protect super-admin
        if ($role->name === 'super-admin') {
            return redirect()
                ->route('admin.roles.index')
                ->with('error', 'Peran Super Admin adalah peran inti sistem dan tidak dapat dihapus.');
        }

        // Protect roles assigned to active users
        if ($role->users()->count() > 0) {
            return redirect()
                ->route('admin.roles.index')
                ->with('error', "Peran \"{$role->name}\" tidak dapat dihapus karena masih digunakan oleh {$role->users()->count()} pengguna.");
        }

        $roleName = $role->name;
        $role->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('roles')
            ->causedBy(auth()->user())
            ->event('deleted')
            ->withProperties(['name' => $roleName])
            ->log("Peran '{$roleName}' telah dihapus");

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Peran \"{$roleName}\" berhasil dihapus.");
    }

    /**
     * Display the Role-Permission Assignment Matrix.
     */
    public function matrix(): View
    {
        $roles = Role::with('permissions')
            ->orderByRaw("CASE WHEN name = 'super-admin' THEN 1 WHEN name = 'admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $groupedPermissions = $this->getGroupedPermissions();

        return view('admin.roles.matrix', compact('roles', 'groupedPermissions'));
    }

    /**
     * Update the Role-Permission Matrix assignments in bulk.
     */
    public function updateMatrix(Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        // Only super-admin or users with explicit role-matrix permission can update the matrix
        if (! $currentUser->hasRole('super-admin') && ! $currentUser->can('role-matrix')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui matriks peran dan izin.');
        }

        $validated = $request->validate([
            'matrix' => ['nullable', 'array'],
            'matrix.*' => ['nullable', 'array'],
            'matrix.*.*' => ['string', 'exists:permissions,name'],
        ]);

        $matrix = $validated['matrix'] ?? [];

        // Exclude super-admin from bulk changes to prevent accidental permission stripping
        $roles = Role::where('name', '!=', 'super-admin')->get();

        foreach ($roles as $role) {
            // Only sync if the role was actually part of the submitted matrix
            if (array_key_exists($role->id, $matrix)) {
                $permissionsForRole = array_filter((array) ($matrix[$role->id] ?? []));
                $role->syncPermissions($permissionsForRole);
            }
        }

        // Always guarantee super-admin retains all system permissions
        $superAdminRole = Role::where('name', 'super-admin')->first();
        if ($superAdminRole) {
            $superAdminRole->syncPermissions(Permission::all());
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        activity('roles')
            ->causedBy($currentUser)
            ->event('updated')
            ->log('Matriks hak akses peran berhasil diperbarui secara massal');

        return redirect()
            ->route('admin.roles.matrix')
            ->with('success', 'Matriks penetapan hak akses berhasil disimpan dan diperbarui.');
    }

    /**
     * Helper to retrieve all permissions grouped by logical module.
     */
    protected function getGroupedPermissions(): Collection
    {
        return Permission::orderBy('name')->get()->groupBy(function (Permission $permission) {
            $name = $permission->name;

            if (Str::startsWith($name, 'user-')) {
                return '1. Manajemen Pengguna';
            }

            if (Str::startsWith($name, 'role-') || Str::contains($name, 'permission')) {
                return '2. Peran & Hak Akses';
            }

            if (Str::startsWith($name, 'article-')) {
                return '3. Artikel & Blog';
            }

            if (Str::startsWith($name, 'category-')) {
                return '4. Kategori Artikel';
            }

            if (Str::startsWith($name, 'media-')) {
                return '5. Media Library';
            }

            if (Str::startsWith($name, 'lead-')) {
                return '6. Laporan Leads';
            }

            if (Str::startsWith($name, 'visitor-')) {
                return '7. Laporan Visitor (Google Analytics)';
            }

            if (Str::startsWith($name, 'menu-')) {
                return '8. Manajemen Menu';
            }

            if (Str::startsWith($name, 'backup-')) {
                return '9. Pencadangan Database & Assets';
            }

            if (Str::startsWith($name, 'activity-log-')) {
                return '10. Audit Activity Log';
            }

            if (Str::startsWith($name, 'setting-')) {
                return '11. Pengaturan Web';
            }

            if (Str::startsWith($name, 'dashboard-') || Str::startsWith($name, 'component-')) {
                return '12. Dashboard & Komponen';
            }

            return 'Lainnya';
        });
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): View
    {
        $currentUser = $request->user();
        $query = User::query()->with('roles');

        // Role check: If current user is not a super-admin, hide all super-admin users
        if (! $currentUser->hasRole('super-admin')) {
            $query->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'super-admin');
            });
        }

        // Search by name or email
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($roleFilter = $request->input('role')) {
            $query->whereHas('roles', function ($q) use ($roleFilter) {
                $q->where('name', $roleFilter);
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        // Get available roles for the filter
        $rolesQuery = Role::query();
        if (! $currentUser->hasRole('super-admin')) {
            $rolesQuery->where('name', '!=', 'super-admin');
        }
        $roles = $rolesQuery->get();

        return view('admin.users.index', compact('users', 'roles', 'currentUser'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(Request $request): View
    {
        $currentUser = $request->user();

        // Get available roles (excluding super-admin if current user is not super-admin)
        $rolesQuery = Role::query();
        if (! $currentUser->hasRole('super-admin')) {
            $rolesQuery->where('name', '!=', 'super-admin');
        }
        $roles = $rolesQuery->get();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$request->role]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna \"{$user->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): View
    {
        $currentUser = $request->user();

        // Check if target user is super-admin and current user is not
        if ($user->hasRole('super-admin') && ! $currentUser->hasRole('super-admin')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah akun Super Administrator.');
        }

        // Get available roles
        $rolesQuery = Role::query();
        if (! $currentUser->hasRole('super-admin')) {
            $rolesQuery->where('name', '!=', 'super-admin');
        }
        $roles = $rolesQuery->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->name = $request->name;
        $user->email = $request->email;

        // If password is provided, hash and update it
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();
        $user->syncRoles([$request->role]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data pengguna \"{$user->name}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        // Permission check: must be super-admin or have user-delete/manage-users permission
        if (! $currentUser->hasRole('super-admin') && ! $currentUser->can('user-delete') && ! $currentUser->can('manage-users')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus akun pengguna.');
        }

        // Self-deletion check
        if ($user->id === $currentUser->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        // Super-admin protection check
        if ($user->hasRole('super-admin') && ! $currentUser->hasRole('super-admin')) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak memiliki hak akses untuk menghapus akun Super Administrator.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna \"{$userName}\" berhasil dihapus.");
    }
}

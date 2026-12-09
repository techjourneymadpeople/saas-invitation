<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of the audit activity logs.
     */
    public function index(Request $request): View
    {
        $query = Activity::with(['causer', 'subject'])->latest();

        // 1. Filter Search (Description, Causer Name, Causer Email)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%")
                    ->orWhereHasMorph('causer', [User::class], function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filter Event (created, updated, deleted, login, logout)
        if ($request->filled('event')) {
            $query->where('event', $request->input('event'));
        }

        // 3. Filter Log Name / Modul
        if ($request->filled('log_name')) {
            $query->where('log_name', $request->input('log_name'));
        }

        // 4. Filter Causer / Pelaku
        if ($request->filled('causer_id')) {
            $query->where('causer_type', User::class)
                ->where('causer_id', $request->input('causer_id'));
        }

        // 5. Filter Date Range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', Carbon::parse($request->input('date_from')));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', Carbon::parse($request->input('date_to')));
        }

        // Statistical Counters (Global or Current Context)
        $stats = [
            'total' => Activity::count(),
            'auth' => Activity::whereIn('event', ['login', 'logout'])->count(),
            'crud' => Activity::whereIn('event', ['created', 'updated'])->count(),
            'delete' => Activity::where('event', 'deleted')->count(),
        ];

        // Available Log Names & Events for dropdown filters
        $logNames = Activity::query()
            ->select('log_name')
            ->distinct()
            ->whereNotNull('log_name')
            ->pluck('log_name');

        $events = Activity::query()
            ->select('event')
            ->distinct()
            ->whereNotNull('event')
            ->pluck('event');

        $users = User::query()
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        $activities = $query->paginate(15)->withQueryString();

        return view('admin.activity-logs.index', compact(
            'activities',
            'stats',
            'logNames',
            'events',
            'users'
        ));
    }

    /**
     * Get JSON details of a specific activity log (for inspect modal).
     */
    public function show(Activity $activity): JsonResponse
    {
        $activity->load(['causer', 'subject']);

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $oldAttributes = $properties['old'] ?? [];
        $newAttributes = $properties['attributes'] ?? [];

        // Remove attributes/old from other properties to avoid duplicate display
        unset($properties['old'], $properties['attributes']);

        return response()->json([
            'id' => $activity->id,
            'description' => $activity->description,
            'event' => $activity->event,
            'log_name' => $activity->log_name,
            'causer' => $activity->causer ? [
                'name' => $activity->causer->name,
                'email' => $activity->causer->email,
                'avatar_url' => $activity->causer->avatar_url ?? null,
            ] : null,
            'subject_type' => $activity->subject_type ? class_basename($activity->subject_type) : null,
            'subject_id' => $activity->subject_id,
            'created_at' => $activity->created_at->format('d M Y, H:i:s'),
            'created_at_human' => $activity->created_at->diffForHumans(),
            'old_attributes' => $oldAttributes,
            'new_attributes' => $newAttributes,
            'custom_properties' => $properties,
        ]);
    }

    /**
     * Clear all activity logs from the database (Super Admin only).
     */
    public function clear(): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('super-admin') && ! $user->can('activity-log-clear') && ! $user->can('activity-log-delete'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk membersihkan log audit sistem.');
        }

        $totalCount = Activity::count();

        Activity::truncate();

        // Log the clearing action itself
        activity('system')
            ->causedBy($user)
            ->event('deleted')
            ->withProperties(['cleared_records' => $totalCount])
            ->log("Seluruh riwayat log audit ({$totalCount} rekaman) berhasil dibersihkan oleh {$user->name}");

        return redirect()
            ->route('admin.activity-logs.index')
            ->with('success', "Seluruh log audit ({$totalCount} baris rekaman) berhasil dibersihkan.");
    }
}

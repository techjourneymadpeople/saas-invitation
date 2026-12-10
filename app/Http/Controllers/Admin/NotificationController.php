<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display a listing of user notifications with filters and pagination.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $query = $user->notifications();

        // Status Filter
        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        // Keyword Search Filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('data->title', 'like', "%{$search}%")
                    ->orWhere('data->message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->paginate(12)->withQueryString();

        // Statistics
        $counts = [
            'total' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'read' => $user->readNotifications()->count(),
        ];

        return view('admin.notifications.index', compact('notifications', 'counts', 'status', 'search'));
    }

    /**
     * Mark a single notification as read and redirect to its action URL if available.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($id);

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        $actionUrl = $notification->data['action_url'] ?? null;

        if ($actionUrl) {
            // Mitigate Open Redirect: Only redirect if internal relative path or matches application host
            $parsedHost = parse_url($actionUrl, PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);

            if (empty($parsedHost) || $parsedHost === $request->getHost() || $parsedHost === $appHost) {
                return redirect()->to($actionUrl);
            }
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Notifikasi telah ditandai sebagai telah dibaca.',
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi berhasil ditandai sebagai dibaca.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Semua notifikasi telah ditandai sebagai telah dibaca.',
        ]);
    }

    /**
     * Delete a single notification.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->delete();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Clear all read notifications.
     */
    public function clearRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->readNotifications()->delete();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Seluruh notifikasi yang telah dibaca berhasil dibersihkan.',
        ]);
    }

    /**
     * Get unread notifications count (JSON).
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}

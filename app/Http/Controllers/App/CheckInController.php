<?php

namespace App\Http\Controllers\App;

use App\Exceptions\QuotaExceededException;
use App\Exports\CheckInsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\CancelCheckInRequest;
use App\Http\Requests\App\ScanCheckInRequest;
use App\Http\Requests\App\SyncCheckInRequest;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CheckInController extends Controller
{
    public function __construct(
        protected CheckInService $checkInService,
        protected QuotaService $quotaService,
    ) {}

    public function index(Request $request, Event $event): View|RedirectResponse
    {
        $user = $request->user();
        $this->checkInService->authorizeOperator($user, $event);

        try {
            $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);
        } catch (QuotaExceededException $e) {
            return redirect()
                ->route('app.events.show', $event)
                ->with('error', $e->getMessage());
        }

        $event->load(['sessions', 'operators']);
        $canManageOperators = $user->hasAnyRole(['tenant-owner', 'tenant-staff', 'super-admin']) || $user->can('event-update');

        $tenantOperators = $canManageOperators
            ? $event->tenant?->users()->orderBy('name')->get(['users.id', 'users.name', 'users.email']) ?? collect()
            : collect();

        $dashboard = $this->buildDashboardPayload($event);

        return view('app.checkin.index', [
            'event' => $event,
            'sessions' => $event->sessions,
            'dashboard' => $dashboard,
            'canManageOperators' => $canManageOperators,
            'tenantOperators' => $tenantOperators,
        ]);
    }

    public function roster(Request $request, Event $event): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);
        $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);

        $checkedInMap = CheckIn::where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->get(['guest_id', 'event_session_id', 'checked_at'])
            ->groupBy('guest_id')
            ->map(fn ($items) => $items->mapWithKeys(fn (CheckIn $ci) => [
                $ci->event_session_id => $ci->checked_at->toIso8601String(),
            ])->all())
            ->all();

        // Data minimal untuk IndexedDB offline: id, nama, kategori, pax, kode, status (tanpa telepon/email)
        $guests = Guest::with('category')
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'pax', 'code'])
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'category' => $guest->category?->name ?? 'Umum',
                'pax' => $guest->pax,
                'code' => $guest->code,
                'checked_sessions' => $checkedInMap[$guest->id] ?? [],
            ])
            ->values();

        return response()->json([
            'event_id' => $event->id,
            'ends_at' => $event->ends_at?->toIso8601String(),
            'guests' => $guests,
        ]);
    }

    public function search(Request $request, Event $event): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);
        $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['guests' => []]);
        }

        $guests = Guest::with('category')
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->where(function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'category_id', 'name', 'pax', 'code'])
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'category' => $guest->category?->name ?? 'Umum',
                'pax' => $guest->pax,
                'code' => $guest->code,
            ])
            ->values();

        return response()->json(['guests' => $guests]);
    }

    public function scan(ScanCheckInRequest $request, Event $event): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);

        try {
            $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);
        } catch (QuotaExceededException $e) {
            return response()->json(['status' => 'invalid', 'message' => $e->getMessage()], 403);
        }

        $result = $this->checkInService->processCheckIn($event, $request->user(), $request->validated());

        $httpStatus = match ($result['status']) {
            'success' => 200,
            'duplicate' => 409,
            default => 422,
        };

        return response()->json($result, $httpStatus);
    }

    public function sync(SyncCheckInRequest $request, Event $event): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);

        try {
            $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);
        } catch (QuotaExceededException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        $payload = $this->checkInService->syncBatch($event, $request->user(), $request->validated('scans'));

        return response()->json($payload);
    }

    public function cancel(CancelCheckInRequest $request, Event $event, CheckIn $checkIn): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);

        try {
            $this->checkInService->cancelCheckIn($event, $checkIn, $request->user(), $request->validated('reason'));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Check-in berhasil dibatalkan.',
        ]);
    }

    public function dashboard(Request $request, Event $event): JsonResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);
        $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);

        return response()->json($this->buildDashboardPayload($event));
    }

    public function export(Request $request, Event $event): BinaryFileResponse
    {
        $this->checkInService->authorizeOperator($request->user(), $event);
        $this->quotaService->ensureCanUseQrCheckin((int) $event->tenant_id);

        return Excel::download(
            new CheckInsExport($event),
            'kehadiran-'.$event->slug.'-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function assignOperator(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['tenant-owner', 'tenant-staff', 'super-admin']) && ! $user->can('event-update')) {
            abort(403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
        ]);

        $member = $event->tenant?->users()->where('users.id', (int) $validated['user_id'])->first();
        if (! $member) {
            return back()->with('error', 'Pengguna bukan anggota tenant ini.');
        }

        $event->operators()->syncWithoutDetaching([
            $member->id => ['tenant_id' => $event->tenant_id],
        ]);

        return back()->with('success', "Operator '{$member->name}' berhasil ditugaskan ke acara ini.");
    }

    public function removeOperator(Request $request, Event $event, User $operator): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['tenant-owner', 'tenant-staff', 'super-admin']) && ! $user->can('event-update')) {
            abort(403);
        }

        $event->operators()->detach($operator->id);

        return back()->with('success', "Operator '{$operator->name}' dihapus dari penugasan acara.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildDashboardPayload(Event $event): array
    {
        $totalInvited = $event->guests()->count();
        $totalInvitedPax = (int) $event->guests()->sum('pax');

        $sessions = $event->sessions()->orderBy('sort')->get()->map(function ($session) use ($event, $totalInvited, $totalInvitedPax) {
            $presentGuests = CheckIn::where('tenant_id', $event->tenant_id)
                ->where('event_id', $event->id)
                ->where('event_session_id', $session->id)
                ->count();
            $presentPax = (int) CheckIn::where('tenant_id', $event->tenant_id)
                ->where('event_id', $event->id)
                ->where('event_session_id', $session->id)
                ->sum('pax_in');

            return [
                'id' => $session->id,
                'title' => $session->title,
                'invited_guests' => $totalInvited,
                'invited_pax' => $totalInvitedPax,
                'present_guests' => $presentGuests,
                'present_pax' => $presentPax,
            ];
        })->values();

        $recent = CheckIn::with(['guest.category', 'session'])
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->latest('received_at')
            ->limit(10)
            ->get()
            ->map(fn (CheckIn $ci) => [
                'id' => $ci->id,
                'event_session_id' => $ci->event_session_id,
                'session_title' => $ci->session?->title ?? '-',
                'guest_name' => $ci->guest?->name ?? '-',
                'category' => $ci->guest?->category?->name ?? 'Umum',
                'pax_in' => $ci->pax_in,
                'method' => $ci->method->value,
                'checked_at_formatted' => $ci->checked_at->format('H:i:s'),
                'can_cancel' => $ci->received_at->diffInSeconds(now()) <= CheckInService::CANCEL_WINDOW_SECONDS,
            ])
            ->values();

        return [
            'sessions' => $sessions,
            'recent' => $recent,
        ];
    }
}

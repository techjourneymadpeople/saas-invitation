<?php

namespace App\Http\Controllers\App;

use App\Enums\InviteStatus;
use App\Exceptions\QuotaExceededException;
use App\Exports\GuestsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreGuestRequest;
use App\Http\Requests\App\UpdateGuestRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Services\GuestQrService;
use App\Services\QuotaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuestController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);
        Gate::authorize('viewAny', Guest::class);

        $event->load('primaryInvitation');

        $query = $event->guests()->with('category')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($inviteStatus = $request->input('invite_status')) {
            $query->where('invite_status', $inviteStatus);
        }

        $guests = $query->paginate(15)->withQueryString();
        $categories = $event->guestCategories()->withCount('guests')->get();
        $categoryOptions = $categories->pluck('name', 'id')->all();
        $invitationSlug = $event->primaryInvitation?->slug ?: $event->slug;

        return view('app.guests.index', [
            'event' => $event,
            'guests' => $guests,
            'categories' => $categories,
            'categoryOptions' => $categoryOptions,
            'inviteStatuses' => InviteStatus::options(),
            'invitationSlug' => $invitationSlug,
        ]);
    }

    public function store(StoreGuestRequest $request, Event $event, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('create', Guest::class);

        try {
            $quotaService->ensureCanAddGuests($event, 1);
        } catch (QuotaExceededException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['quota' => $e->getMessage()]);
        }

        $data = $request->validated();
        $data['invite_status'] = $data['invite_status'] ?? InviteStatus::Pending->value;

        $event->guests()->create($data);

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Tamu berhasil ditambahkan.');
    }

    public function update(UpdateGuestRequest $request, Event $event, Guest $guest): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('update', $guest);

        if ((int) $guest->event_id !== (int) $event->id) {
            abort(404);
        }

        $guest->update($request->validated());

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Event $event, Guest $guest): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('delete', $guest);

        if ((int) $guest->event_id !== (int) $event->id) {
            abort(404);
        }

        $guest->delete();

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Tamu berhasil dihapus.');
    }

    public function exportExcel(Event $event): BinaryFileResponse
    {
        Gate::authorize('view', $event);
        if (! request()->user()?->can('guest-export')) {
            abort(403);
        }

        $event->load('primaryInvitation');
        $invitationSlug = $event->primaryInvitation?->slug ?: $event->slug;
        $fileName = 'tamu-'.$event->slug.'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new GuestsExport($event, $invitationSlug), $fileName);
    }

    public function exportPdf(Event $event): Response
    {
        Gate::authorize('view', $event);
        if (! request()->user()?->can('guest-export')) {
            abort(403);
        }

        $event->load('primaryInvitation');
        $invitationSlug = $event->primaryInvitation?->slug ?: $event->slug;
        $guests = $event->guests()->with('category')->orderBy('name')->get();

        $pdf = Pdf::loadView('app.guests.pdf', [
            'event' => $event,
            'guests' => $guests,
            'invitationSlug' => $invitationSlug,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('tamu-'.$event->slug.'-'.now()->format('Ymd-His').'.pdf');
    }

    public function downloadQrPng(Event $event, Guest $guest, GuestQrService $qrService): Response
    {
        Gate::authorize('view', $event);
        Gate::authorize('view', $guest);

        if ((int) $guest->event_id !== (int) $event->id) {
            abort(404);
        }

        $png = $qrService->renderPng($guest);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="qr-'.$guest->code.'.png"',
        ]);
    }

    public function downloadQrPdf(Event $event, Guest $guest, GuestQrService $qrService): Response
    {
        Gate::authorize('view', $event);
        Gate::authorize('view', $guest);

        if ((int) $guest->event_id !== (int) $event->id) {
            abort(404);
        }

        return $qrService->downloadPdf($guest);
    }
}

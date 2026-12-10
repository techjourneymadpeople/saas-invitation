<?php

namespace App\Http\Controllers\App;

use App\Enums\RsvpStatus;
use App\Enums\WishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreGiftAccountRequest;
use App\Models\Event;
use App\Models\GiftAccount;
use App\Models\Wish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventInteractionController extends Controller
{
    public function index(Event $event): View
    {
        Gate::authorize('view', $event);

        $rsvps = $event->rsvps()
            ->with('guest')
            ->latest()
            ->paginate(20, ['*'], 'rsvp_page');

        $rsvpStats = [
            'total' => $event->rsvps()->count(),
            'attending' => $event->rsvps()->where('status', RsvpStatus::Attending)->count(),
            'attending_pax' => (int) $event->rsvps()->where('status', RsvpStatus::Attending)->sum('pax'),
            'declined' => $event->rsvps()->where('status', RsvpStatus::Declined)->count(),
            'maybe' => $event->rsvps()->where('status', RsvpStatus::Maybe)->count(),
        ];

        $wishes = $event->wishes()
            ->latest()
            ->paginate(20, ['*'], 'wish_page');

        $giftAccounts = $event->giftAccounts()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $sessions = $event->sessions()
            ->orderBy('sort')
            ->pluck('title', 'id');

        return view('app.interactions.index', compact(
            'event',
            'rsvps',
            'rsvpStats',
            'wishes',
            'giftAccounts',
            'sessions',
        ));
    }

    public function approveWish(Event $event, Wish $wish): RedirectResponse
    {
        abort_unless($wish->event_id === $event->id, 404);
        Gate::authorize('moderate', $wish);

        $wish->update([
            'status' => WishStatus::Approved,
            'moderated_at' => now(),
        ]);

        return back()->with('success', 'Ucapan disetujui dan tampil di undangan publik.');
    }

    public function rejectWish(Event $event, Wish $wish): RedirectResponse
    {
        abort_unless($wish->event_id === $event->id, 404);
        Gate::authorize('moderate', $wish);

        $wish->update([
            'status' => WishStatus::Rejected,
            'moderated_at' => now(),
        ]);

        return back()->with('success', 'Ucapan ditolak.');
    }

    public function destroyWish(Event $event, Wish $wish): RedirectResponse
    {
        abort_unless($wish->event_id === $event->id, 404);
        Gate::authorize('delete', $wish);

        $wish->delete();

        return back()->with('success', 'Ucapan dihapus.');
    }

    public function storeGiftAccount(StoreGiftAccountRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();

        $event->giftAccounts()->create([
            'type' => $data['type'],
            'provider' => $data['provider'],
            'account_number' => $data['account_number'] ?? null,
            'account_name' => $data['account_name'],
            'qris_image_url' => $data['qris_image_url'] ?? null,
            'sort' => $data['sort'] ?? ($event->giftAccounts()->count() + 1),
            'is_active' => true,
        ]);

        return back()->with('success', 'Rekening / amplop digital berhasil ditambahkan.');
    }

    public function destroyGiftAccount(Event $event, GiftAccount $giftAccount): RedirectResponse
    {
        abort_unless($giftAccount->event_id === $event->id, 404);
        Gate::authorize('delete', $giftAccount);

        $giftAccount->delete();

        return back()->with('success', 'Rekening / amplop digital dihapus.');
    }
}

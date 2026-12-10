<?php

namespace App\Http\Controllers\App;

use App\Enums\InviteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreGuestRequest;
use App\Http\Requests\App\UpdateGuestRequest;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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

    public function store(StoreGuestRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('create', Guest::class);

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
}

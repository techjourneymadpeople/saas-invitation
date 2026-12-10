<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreEventSessionRequest;
use App\Http\Requests\App\UpdateEventSessionRequest;
use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EventSessionController extends Controller
{
    public function store(StoreEventSessionRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $data['sort'] = $data['sort'] ?? ($event->sessions()->count() + 1);

        $event->sessions()->create($data);

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Sesi acara berhasil ditambahkan.');
    }

    public function update(UpdateEventSessionRequest $request, Event $event, EventSession $session): RedirectResponse
    {
        Gate::authorize('update', $event);

        if ((int) $session->event_id !== (int) $event->id) {
            abort(404);
        }

        $session->update($request->validated());

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Sesi acara berhasil diperbarui.');
    }

    public function destroy(Event $event, EventSession $session): RedirectResponse
    {
        Gate::authorize('update', $event);

        if ((int) $session->event_id !== (int) $event->id) {
            abort(404);
        }

        $session->delete();

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Sesi acara berhasil dihapus.');
    }
}

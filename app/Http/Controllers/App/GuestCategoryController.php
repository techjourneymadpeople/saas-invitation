<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreGuestCategoryRequest;
use App\Http\Requests\App\UpdateGuestCategoryRequest;
use App\Models\Event;
use App\Models\GuestCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GuestCategoryController extends Controller
{
    public function store(StoreGuestCategoryRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('create', GuestCategory::class);

        $event->guestCategories()->create($request->validated());

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Kategori tamu berhasil ditambahkan.');
    }

    public function update(UpdateGuestCategoryRequest $request, Event $event, GuestCategory $category): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('update', $category);

        if ((int) $category->event_id !== (int) $event->id) {
            abort(404);
        }

        $category->update($request->validated());

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Kategori tamu berhasil diperbarui.');
    }

    public function destroy(Event $event, GuestCategory $category): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('delete', $category);

        if ((int) $category->event_id !== (int) $event->id) {
            abort(404);
        }

        $category->delete();

        return redirect()
            ->route('app.events.guests.index', $event)
            ->with('success', 'Kategori tamu berhasil dihapus.');
    }
}

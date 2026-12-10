<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\UpdateInvitationRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function update(UpdateInvitationRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $invitation = $event->primaryInvitation;

        $content = array_merge($invitation?->content ?? [], [
            'theme' => $data['theme'],
            'host_names' => $data['host_names'] ?? '',
            'greeting' => $data['greeting'] ?? '',
        ]);

        $payload = [
            'title' => $data['title'],
            'slug' => $data['slug'],
            'content' => $content,
            'is_published' => (bool) ($data['is_published'] ?? false),
        ];

        if ($invitation) {
            $invitation->update($payload);
        } else {
            $event->invitations()->create($payload);
        }

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Pengaturan undangan berhasil disimpan.');
    }
}

<?php

namespace App\Http\Controllers\App;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\UpdateInvitationRequest;
use App\Models\Event;
use App\Models\Invitation;
use App\Services\InvitationPublishService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function update(
        UpdateInvitationRequest $request,
        Event $event,
        InvitationPublishService $publishService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $invitation = $event->primaryInvitation;

        $content = array_merge($invitation?->content ?? [], [
            'theme' => $data['theme'],
            'host_names' => $data['host_names'] ?? '',
            'greeting' => $data['greeting'] ?? '',
        ]);

        $shouldPublish = (bool) ($data['is_published'] ?? false);

        $payload = [
            'title' => $data['title'],
            'slug' => $data['slug'],
            'content' => $content,
            'is_published' => $shouldPublish,
        ];

        $candidate = $invitation ? $invitation->replicate() : new Invitation(['event_id' => $event->id]);
        if ($invitation) {
            $candidate->id = $invitation->id;
            $candidate->template_version_id = $invitation->template_version_id;
        }
        $candidate->fill($payload);

        if ($shouldPublish) {
            $errors = $publishService->validateCompleteness($event, $candidate);
            if ($errors !== []) {
                return back()
                    ->withInput()
                    ->withErrors(['publish' => $errors]);
            }
        }

        if ($invitation) {
            $invitation->update($payload);
        } else {
            $event->invitations()->create($payload);
        }

        if ($shouldPublish && $event->status === EventStatus::Draft) {
            $event->update(['status' => EventStatus::Published]);
        }

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Pengaturan undangan berhasil disimpan.');
    }

    public function publish(
        Request $request,
        Event $event,
        InvitationPublishService $publishService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            return back()->withErrors([
                'publish' => ['Pengaturan undangan belum dibuat.'],
            ]);
        }

        if ($request->filled('slug')) {
            $requestedSlug = Str::lower(trim((string) $request->input('slug')));
            if (! preg_match('/^[a-z0-9_-]+$/', $requestedSlug)) {
                return back()->withErrors([
                    'slug' => 'Slug hanya boleh berisi huruf kecil, angka, tanda hubung (-), dan garis bawah (_).',
                ])->withInput();
            }

            if ($publishService->isReservedSlug($requestedSlug)) {
                $suggestion = $publishService->suggestAvailableSlug($requestedSlug, $invitation->id);

                return back()->withErrors([
                    'slug' => "Slug '{$requestedSlug}' dicadangkan oleh sistem. Gunakan slug lain, misalnya '{$suggestion}'.",
                ])->withInput();
            }

            if (! $publishService->isSlugAvailable($requestedSlug, $invitation->id)) {
                $suggestion = $publishService->suggestAvailableSlug($requestedSlug, $invitation->id);

                return back()->withErrors([
                    'slug' => "Slug '{$requestedSlug}' sudah digunakan undangan lain. Contoh slug yang tersedia: '{$suggestion}'.",
                ])->withInput();
            }

            $invitation->slug = $requestedSlug;
        }

        $errors = $publishService->validateCompleteness($event, $invitation);
        if ($errors !== []) {
            return back()->withErrors([
                'publish' => $errors,
            ]);
        }

        $invitation->is_published = true;
        $invitation->save();

        if ($event->status === EventStatus::Draft) {
            $event->update(['status' => EventStatus::Published]);
        }

        return back()->with('success', "Undangan berhasil diterbitkan di /{$invitation->slug}.");
    }

    public function unpublish(Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            abort(404);
        }

        $invitation->update(['is_published' => false]);

        return back()->with('success', 'Undangan berhasil ditarik kembali (unpublished).');
    }

    public function checkSlug(
        Request $request,
        Event $event,
        InvitationPublishService $publishService,
    ): JsonResponse {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        $rawSlug = Str::lower(trim((string) $request->query('slug', '')));

        if ($rawSlug === '' || ! preg_match('/^[a-z0-9_-]+$/', $rawSlug)) {
            return response()->json([
                'available' => false,
                'slug' => $rawSlug,
                'suggestion' => $publishService->suggestAvailableSlug($rawSlug ?: $event->slug, $invitation?->id),
                'message' => 'Slug hanya boleh berisi huruf kecil, angka, tanda hubung (-), atau garis bawah (_).',
            ]);
        }

        if ($publishService->isReservedSlug($rawSlug)) {
            $suggestion = $publishService->suggestAvailableSlug($rawSlug, $invitation?->id);

            return response()->json([
                'available' => false,
                'slug' => $rawSlug,
                'suggestion' => $suggestion,
                'message' => "Slug '{$rawSlug}' dicadangkan sistem. Saran: '{$suggestion}'.",
            ]);
        }

        $available = $publishService->isSlugAvailable($rawSlug, $invitation?->id);
        $suggestion = $available ? null : $publishService->suggestAvailableSlug($rawSlug, $invitation?->id);

        return response()->json([
            'available' => $available,
            'slug' => $rawSlug,
            'suggestion' => $suggestion,
            'message' => $available
                ? 'Slug tersedia.'
                : "Slug '{$rawSlug}' sudah digunakan. Saran: '{$suggestion}'.",
        ]);
    }

    public function generatePreviewToken(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            return back()->withErrors([
                'publish' => ['Pengaturan undangan belum dibuat.'],
            ]);
        }

        $validated = $request->validate([
            'expires_in_days' => ['nullable', 'integer', 'in:7,30'],
        ]);

        $days = $validated['expires_in_days'] ?? null;

        $invitation->forceFill([
            'preview_token' => Str::random(40),
            'preview_expires_at' => $days ? now()->addDays((int) $days) : null,
        ])->save();

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Tautan preview bertoken baru berhasil dibuat.');
    }

    public function revokePreviewToken(Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if ($invitation) {
            $invitation->forceFill([
                'preview_token' => null,
                'preview_expires_at' => null,
            ])->save();
        }

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', 'Tautan preview bertoken telah dicabut.');
    }
}

<?php

namespace App\Http\Controllers\App;

use App\Enums\TemplateStatus;
use App\Exceptions\AiProviderException;
use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\GenerateInvitationWithAiRequest;
use App\Http\Requests\App\ReviseInvitationWithAiRequest;
use App\Http\Requests\App\SelectInvitationTemplateRequest;
use App\Http\Requests\App\UpdateInvitationContentRequest;
use App\Http\Requests\App\UploadInvitationMusicRequest;
use App\Models\Event;
use App\Models\MusicTrack;
use App\Models\Template;
use App\Services\AiInvitationService;
use App\Services\InvitationPublishService;
use App\Services\InvitationRenderer;
use App\Services\MediaService;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationCustomizationController extends Controller
{
    public function edit(Event $event, InvitationPublishService $publishService, QuotaService $quotaService): View
    {
        Gate::authorize('update', $event);

        $event->load(['primaryInvitation.templateVersion.template', 'sessions']);
        $invitation = $event->primaryInvitation;

        $templates = Template::where('status', TemplateStatus::Published)
            ->whereNotNull('current_version_id')
            ->with('currentVersion')
            ->orderBy('name')
            ->get();

        $musicTracks = MusicTrack::availableForTenant((int) $event->tenant_id)
            ->orderByRaw('tenant_id IS NULL DESC')
            ->orderBy('title')
            ->get();

        $fields = $invitation?->templateVersion?->fields ?? [];

        return view('app.invitations.edit', [
            'event' => $event,
            'invitation' => $invitation,
            'templates' => $templates,
            'fields' => $fields,
            'musicTracks' => $musicTracks,
            'publishMissing' => $publishService->validateCompleteness($event, $invitation),
            'remainingAiQuota' => $invitation ? $quotaService->remainingAiGenerations($invitation) : null,
        ]);
    }

    public function selectTemplate(
        SelectInvitationTemplateRequest $request,
        Event $event,
        QuotaService $quotaService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $template = Template::where('status', TemplateStatus::Published)
            ->with('currentVersion')
            ->findOrFail($request->integer('template_id'));

        try {
            $quotaService->ensureCanUseTemplate($template, (int) $event->tenant_id);
        } catch (QuotaExceededException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['template_id' => $e->getMessage(), 'quota' => $e->getMessage()]);
        }

        if (! $template->currentVersion) {
            return back()->with('error', 'Template belum memiliki versi yang diterbitkan.');
        }

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            $invitation = $event->invitations()->create([
                'title' => $event->name,
                'slug' => $event->slug,
                'template_version_id' => $template->currentVersion->id,
                'content' => [],
                'is_published' => false,
            ]);
        } else {
            $invitation->update([
                'template_version_id' => $template->currentVersion->id,
            ]);
        }

        return redirect()
            ->route('app.events.invitation.customize', $event)
            ->with('success', "Template '{$template->name}' berhasil dipilih.");
    }

    public function generateWithAi(
        GenerateInvitationWithAiRequest $request,
        Event $event,
        AiInvitationService $aiInvitationService,
        QuotaService $quotaService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            abort(404);
        }

        try {
            $quotaService->ensureCanUseAiGeneration($invitation);
            $aiInvitationService->generateFromTemplate($invitation, $request->validated());
        } catch (QuotaExceededException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['quota' => $e->getMessage()]);
        } catch (AiProviderException|\Throwable $e) {
            return back()->with('error', "Gagal generate undangan dengan AI: {$e->getMessage()}");
        }

        return redirect()
            ->route('app.events.invitation.customize', $event)
            ->with('success', 'Desain undangan berhasil di-generate AI! Silakan cek preview atau lakukan revisi lewat chat.');
    }

    public function reviseWithAi(
        ReviseInvitationWithAiRequest $request,
        Event $event,
        AiInvitationService $aiInvitationService,
        QuotaService $quotaService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            abort(404);
        }

        try {
            $quotaService->ensureCanUseAiGeneration($invitation);
            $aiInvitationService->reviseByChat($invitation, $request->validated('instruction'));
        } catch (QuotaExceededException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['quota' => $e->getMessage()]);
        } catch (AiProviderException|\Throwable $e) {
            return back()->with('error', "Gagal merevisi undangan dengan AI: {$e->getMessage()}");
        }

        return redirect()
            ->route('app.events.invitation.customize', $event)
            ->with('success', 'Perubahan dari chat AI berhasil diterapkan.');
    }

    public function updateContent(UpdateInvitationContentRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            abort(404);
        }

        $validated = $request->validated();
        $content = $invitation->content ?? [];

        if (isset($validated['fields']) && is_array($validated['fields'])) {
            $content = array_replace_recursive($content, $validated['fields']);
        }

        if (array_key_exists('gallery_images', $validated)) {
            $content['gallery'] = collect($validated['gallery_images'] ?? [])
                ->map(fn (array $item): array => [
                    'url' => trim((string) ($item['url'] ?? '')),
                    'caption' => trim((string) ($item['caption'] ?? '')),
                ])
                ->filter(fn (array $item): bool => $item['url'] !== '')
                ->values()
                ->all();
        }

        if (! empty($validated['gallery_layout'])) {
            $content['gallery_layout'] = $validated['gallery_layout'];
        }

        if (! empty($validated['music_track_id'])) {
            $track = MusicTrack::availableForTenant((int) $event->tenant_id)
                ->findOrFail((int) $validated['music_track_id']);

            $content['music'] = [
                'track_id' => $track->id,
                'title' => $track->title,
                'url' => $track->url,
                'autoplay' => (bool) ($validated['music_autoplay'] ?? true),
                'loop' => (bool) ($validated['music_loop'] ?? true),
            ];
        } else {
            unset($content['music']);
        }

        $invitation->update([
            'content' => $content,
        ]);

        return redirect()
            ->route('app.events.invitation.customize', $event)
            ->with('success', 'Data undangan berhasil disimpan.');
    }

    public function uploadMusic(
        UploadInvitationMusicRequest $request,
        Event $event,
        MediaService $mediaService,
        QuotaService $quotaService,
    ): RedirectResponse {
        Gate::authorize('update', $event);

        try {
            $quotaService->ensureCanUploadMedia((int) $request->file('audio_file')->getSize(), (int) $event->tenant_id);
        } catch (QuotaExceededException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['audio_file' => $e->getMessage(), 'quota' => $e->getMessage()]);
        }

        $invitation = $event->primaryInvitation;
        if (! $invitation) {
            abort(404);
        }

        $validated = $request->validated();

        $track = DB::transaction(function () use ($request, $event, $mediaService, $validated): MusicTrack {
            $media = $mediaService->processAndStore(
                $request->file('audio_file'),
                $request->user()?->id,
                $validated['title'],
                'music'
            );

            return MusicTrack::create([
                'tenant_id' => $event->tenant_id,
                'title' => $validated['title'],
                'artist' => $validated['artist'] ?? null,
                'media_file_id' => $media->id,
                'url' => $media->url,
                'is_active' => true,
            ]);
        });

        $content = $invitation->content ?? [];
        $content['music'] = [
            'track_id' => $track->id,
            'title' => $track->title,
            'url' => $track->url,
            'autoplay' => true,
            'loop' => true,
        ];
        $invitation->update(['content' => $content]);

        return redirect()
            ->route('app.events.invitation.customize', $event)
            ->with('success', "Musik '{$track->title}' berhasil diunggah dan dipilih.");
    }

    public function preview(Request $request, Event $event, InvitationRenderer $renderer): View
    {
        Gate::authorize('view', $event);

        $event->load(['primaryInvitation', 'sessions']);
        $invitation = $event->primaryInvitation;

        $width = in_array((int) $request->input('width', 390), [360, 390], true)
            ? (int) $request->input('width', 390)
            : 390;

        $content = $invitation?->content ?? [];
        $rendered = $invitation ? $renderer->render($invitation) : [
            'html' => '',
            'css' => '',
            'token_data' => [],
            'music' => $content['music'] ?? null,
        ];

        return view('app.invitations.preview', [
            'event' => $event,
            'invitation' => $invitation,
            'version' => null,
            'width' => $width,
            'renderedHtml' => $rendered['html'] ?? '',
            'renderedCss' => $rendered['css'] ?? '',
            'tokenData' => $rendered['token_data'] ?? [],
            'music' => $rendered['music'] ?? ($content['music'] ?? null),
        ]);
    }
}

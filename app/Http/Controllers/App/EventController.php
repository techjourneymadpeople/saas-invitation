<?php

namespace App\Http\Controllers\App;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\TemplateStatus;
use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreEventRequest;
use App\Http\Requests\App\UpdateEventRequest;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Template;
use App\Services\InvitationPublishService;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Event::class);

        $events = Event::with(['primaryInvitation'])
            ->withCount('sessions')
            ->latest()
            ->paginate(15);

        return view('app.events.index', compact('events'));
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        $selectedTemplate = null;
        if ($templateId = session('selected_template_id')) {
            $selectedTemplate = Template::where('status', TemplateStatus::Published)
                ->whereNotNull('current_version_id')
                ->find((int) $templateId);
        }

        return view('app.events.create', [
            'eventTypes' => EventType::options(),
            'eventStatuses' => EventStatus::options(),
            'timezones' => $this->timezoneOptions(),
            'selectedTemplate' => $selectedTemplate,
        ]);
    }

    public function store(StoreEventRequest $request, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        try {
            $quotaService->ensureCanCreateEvent();
        } catch (QuotaExceededException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['quota' => $e->getMessage()]);
        }

        $data = $request->validated();
        $slug = ! empty($data['slug'])
            ? $data['slug']
            : $this->generateUniqueEventSlug($data['name']);

        $selectedTemplateVersionId = null;
        if ($templateId = $request->session()->pull('selected_template_id')) {
            $template = Template::where('status', TemplateStatus::Published)
                ->whereNotNull('current_version_id')
                ->find((int) $templateId);

            if ($template) {
                try {
                    $quotaService->ensureCanUseTemplate($template);
                    $selectedTemplateVersionId = $template->current_version_id;
                } catch (QuotaExceededException) {
                    // Tetap izinkan pembuatan acara tanpa template premium jika paket belum mendukung
                }
            }
        }

        $event = DB::transaction(function () use ($data, $slug, $selectedTemplateVersionId): Event {
            $event = Event::create([
                'name' => $data['name'],
                'type' => $data['type'],
                'slug' => $slug,
                'timezone' => $data['timezone'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'status' => $data['status'],
                'expires_at' => $data['expires_at'] ?? null,
            ]);

            $invitationSlug = $this->generateUniqueInvitationSlug($slug);

            $event->invitations()->create([
                'title' => $event->name,
                'slug' => $invitationSlug,
                'template_version_id' => $selectedTemplateVersionId,
                'content' => [
                    'theme' => 'classic-gold',
                    'host_names' => '',
                    'greeting' => '',
                ],
                'is_published' => false,
            ]);

            return $event;
        });

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', "Acara '{$event->name}' berhasil dibuat.");
    }

    public function show(Event $event, InvitationPublishService $publishService): View
    {
        Gate::authorize('view', $event);

        $event->load(['sessions', 'primaryInvitation.templateVersion']);
        $invitation = $event->primaryInvitation;

        return view('app.events.show', [
            'event' => $event,
            'invitation' => $invitation,
            'themeOptions' => Invitation::temporaryThemeOptions(),
            'publishMissing' => $publishService->validateCompleteness($event, $invitation),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('app.events.edit', [
            'event' => $event,
            'eventTypes' => EventType::options(),
            'eventStatuses' => EventStatus::options(),
            'timezones' => $this->timezoneOptions(),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        return redirect()
            ->route('app.events.show', $event)
            ->with('success', "Acara '{$event->name}' berhasil diperbarui.");
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $name = $event->name;
        $event->delete();

        return redirect()
            ->route('app.events.index')
            ->with('success', "Acara '{$name}' berhasil dihapus.");
    }

    protected function generateUniqueEventSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'acara';
        $slug = $base;

        while (Event::withoutGlobalScopes()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    protected function generateUniqueInvitationSlug(string $base): string
    {
        $slug = $base;

        while (Invitation::withoutGlobalScopes()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    /**
     * @return array<string, string>
     */
    protected function timezoneOptions(): array
    {
        return [
            'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
            'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
            'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
        ];
    }
}

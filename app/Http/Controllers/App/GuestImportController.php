<?php

namespace App\Http\Controllers\App;

use App\Enums\GuestImportStatus;
use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreGuestImportRequest;
use App\Jobs\ProcessGuestImportJob;
use App\Models\Event;
use App\Models\GuestImport;
use App\Services\GuestImportService;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuestImportController extends Controller
{
    public function __construct(
        protected GuestImportService $importService,
    ) {}

    public function index(Event $event): View
    {
        Gate::authorize('view', $event);
        Gate::authorize('create', GuestImport::class);

        $imports = GuestImport::where('event_id', $event->id)
            ->latest()
            ->paginate(10);

        return view('app.guests.import', [
            'event' => $event,
            'imports' => $imports,
            'activeImport' => null,
        ]);
    }

    public function upload(StoreGuestImportRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('create', GuestImport::class);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'csv');
        $storedName = Str::uuid()->toString().'.'.$extension;
        $relativePath = "imports/guests/{$event->tenant_id}/{$storedName}";

        Storage::disk('local')->putFileAs(
            "imports/guests/{$event->tenant_id}",
            $file,
            $storedName
        );

        $absolutePath = Storage::disk('local')->path($relativePath);
        $preview = $this->importService->buildPreview($event, $absolutePath);

        $guestImport = GuestImport::create([
            'tenant_id' => $event->tenant_id,
            'event_id' => $event->id,
            'user_id' => $request->user()?->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $relativePath,
            'status' => GuestImportStatus::PendingPreview,
            'total_rows' => $preview['total_rows'],
            'imported_count' => 0,
            'skipped_count' => $preview['skipped_count'],
            'failed_count' => $preview['failed_count'],
            'preview_rows' => $preview['preview_rows'],
            'errors' => $preview['errors'],
        ]);

        return redirect()
            ->route('app.events.guests.import.show', [$event, $guestImport])
            ->with('success', 'Berkas berhasil diunggah. Periksa pratinjau sebelum konfirmasi import.');
    }

    public function show(Event $event, GuestImport $guestImport): View
    {
        Gate::authorize('view', $event);
        Gate::authorize('view', $guestImport);

        if ((int) $guestImport->event_id !== (int) $event->id) {
            abort(404);
        }

        $imports = GuestImport::where('event_id', $event->id)
            ->latest()
            ->paginate(10);

        return view('app.guests.import', [
            'event' => $event,
            'imports' => $imports,
            'activeImport' => $guestImport,
        ]);
    }

    public function confirm(Event $event, GuestImport $guestImport, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('view', $event);
        Gate::authorize('view', $guestImport);

        if ((int) $guestImport->event_id !== (int) $event->id) {
            abort(404);
        }

        if ($guestImport->status !== GuestImportStatus::PendingPreview) {
            return redirect()
                ->route('app.events.guests.import.show', [$event, $guestImport])
                ->with('info', 'Import ini sudah dikonfirmasi atau sedang diproses.');
        }

        $estimatedNewRows = (int) ($guestImport->valid_rows ?? 0);
        if ($estimatedNewRows <= 0) {
            $estimatedNewRows = max(1, (int) $guestImport->total_rows - (int) $guestImport->skipped_count - (int) $guestImport->failed_count);
        }

        try {
            $quotaService->ensureCanAddGuests($event, $estimatedNewRows);
        } catch (QuotaExceededException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['quota' => $e->getMessage()]);
        }

        $guestImport->update([
            'status' => GuestImportStatus::Queued,
        ]);

        ProcessGuestImportJob::dispatch($guestImport->id, (int) $guestImport->tenant_id);

        return redirect()
            ->route('app.events.guests.import.show', [$event, $guestImport])
            ->with('success', 'Import tamu masuk ke antrean dan sedang diproses.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLeadRequest;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    /**
     * Display a listing of leads with filters & KPI statistics.
     */
    public function index(Request $request): View
    {
        $query = Lead::query()->latest();

        // Search Filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Source Filter
        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }

        $leads = $query->paginate(10)->withQueryString();

        // KPI Statistics
        $stats = [
            'total' => Lead::count(),
            'new' => Lead::where('status', 'new')->count(),
            'in_progress' => Lead::whereIn('status', ['contacted', 'in_progress'])->count(),
            'converted' => Lead::where('status', 'converted')->count(),
        ];

        $statuses = Lead::statuses();
        $sources = Lead::select('source')->distinct()->whereNotNull('source')->pluck('source');

        return view('admin.leads.index', compact('leads', 'stats', 'statuses', 'sources'));
    }

    /**
     * Display lead detail in JSON for modal drawer.
     */
    public function show(Lead $lead)
    {
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'id' => $lead->id,
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'company' => $lead->company,
                'subject' => $lead->subject,
                'message' => $lead->message,
                'source' => $lead->source,
                'status' => $lead->status,
                'status_meta' => $lead->status_meta,
                'notes' => $lead->notes,
                'created_at_formatted' => format_datetime($lead->created_at),
                'created_at_human' => $lead->created_at->diffForHumans(),
            ]);
        }

        return redirect()->route('admin.leads.index');
    }

    /**
     * Update lead status and follow-up notes.
     */
    public function update(UpdateLeadRequest $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validated();

        $oldStatus = $lead->status;
        $lead->update($validated);

        activity('leads')
            ->causedBy(auth()->user())
            ->performedOn($lead)
            ->event('updated')
            ->withProperties([
                'old_status' => $oldStatus,
                'new_status' => $lead->status,
                'notes' => $lead->notes,
            ])
            ->log("Status prospek '{$lead->name}' diubah dari '{$oldStatus}' ke '{$lead->status}'");

        return redirect()
            ->route('admin.leads.index')
            ->with('success', "Status prospek \"{$lead->name}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified lead.
     */
    public function destroy(Lead $lead): RedirectResponse
    {
        $name = $lead->name;
        $lead->delete();

        activity('leads')
            ->causedBy(auth()->user())
            ->event('deleted')
            ->withProperties(['name' => $name])
            ->log("Prospek '{$name}' telah dihapus dari sistem");

        return redirect()
            ->route('admin.leads.index')
            ->with('success', "Prospek \"{$name}\" berhasil dihapus.");
    }

    /**
     * Export leads data as CSV.
     */
    public function export(): StreamedResponse
    {
        $leads = Lead::latest()->get();
        $fileName = 'laporan-leads-' . date('Y-m-d-His') . '.csv';

        activity('leads')
            ->causedBy(auth()->user())
            ->event('exported')
            ->log("Mengekspor seluruh data laporan leads ke format CSV");

        return response()->streamDownload(function () use ($leads) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Nama', 'Email', 'Telepon/WA', 'Perusahaan', 'Topik/Subject', 'Pesan', 'Sumber', 'Status', 'Catatan', 'Tanggal Masuk']);

            foreach ($leads as $lead) {
                fputcsv($handle, [
                    $lead->id,
                    $this->escapeCsvCell($lead->name),
                    $this->escapeCsvCell($lead->email),
                    $this->escapeCsvCell($lead->phone),
                    $this->escapeCsvCell($lead->company),
                    $this->escapeCsvCell($lead->subject),
                    $this->escapeCsvCell($lead->message),
                    $this->escapeCsvCell($lead->source),
                    $this->escapeCsvCell($lead->status),
                    $this->escapeCsvCell($lead->notes),
                    format_datetime($lead->created_at),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Escape cell values to prevent CSV formula injection (DDE attacks).
     */
    protected function escapeCsvCell($value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if (strlen($str) > 0 && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $str;
        }

        return $str;
    }
}

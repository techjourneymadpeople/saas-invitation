<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitorReportController extends Controller
{
    /**
     * Display Google Analytics visitor reports
     */
    public function index(Request $request, GoogleAnalyticsService $gaService): View
    {
        $days = (int) $request->input('days', 30);
        if (! in_array($days, [7, 30, 90])) {
            $days = 30;
        }

        $stats = $gaService->getVisitorStats($days);

        return view('admin.reports.visitors.index', [
            'stats' => $stats,
            'currentDays' => $days,
        ]);
    }

    /**
     * Force refresh visitor analytics cache
     */
    public function refresh(Request $request, GoogleAnalyticsService $gaService): RedirectResponse
    {
        $days = (int) $request->input('days', 30);
        $gaService->getVisitorStats($days, true);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Data analitik pengunjung berhasil diperbarui!',
        ]);
    }
}

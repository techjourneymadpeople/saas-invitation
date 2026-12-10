<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard panel pelanggan (/app).
     */
    public function index(TenantContext $tenantContext): View
    {
        return view('app.dashboard', [
            'tenant' => $tenantContext->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Invitation;
use App\Support\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard panel pelanggan (/app).
     */
    public function index(TenantContext $tenantContext): View
    {
        $tenant = $tenantContext->get();
        $firstEvent = Event::query()->latest('id')->first();

        $hasEvent = $firstEvent !== null;
        $hasTemplate = Invitation::query()->whereNotNull('template_version_id')->exists();
        $hasGuest = Guest::query()->exists();
        $hasPublished = Invitation::query()->where('is_published', true)->exists();

        $steps = [
            [
                'label' => 'Buat Acara Pertama',
                'desc' => 'Tentukan nama acara, tanggal, dan jadwal sesi.',
                'done' => $hasEvent,
                'url' => $hasEvent ? route('app.events.show', $firstEvent) : route('app.events.create'),
                'cta' => $hasEvent ? 'Lihat Acara' : 'Buat Acara',
            ],
            [
                'label' => 'Pilih & Kustomisasi Template',
                'desc' => 'Pilih desain undangan dan isi data mempelai/acara.',
                'done' => $hasTemplate,
                'url' => $hasEvent ? route('app.events.invitation.customize', $firstEvent) : route('app.events.create'),
                'cta' => $hasTemplate ? 'Ubah Desain' : 'Pilih Template',
            ],
            [
                'label' => 'Tambah Daftar Tamu',
                'desc' => 'Tambahkan atau impor tamu untuk link personal.',
                'done' => $hasGuest,
                'url' => $hasEvent ? route('app.events.guests.index', $firstEvent) : route('app.events.create'),
                'cta' => $hasGuest ? 'Kelola Tamu' : 'Tambah Tamu',
            ],
            [
                'label' => 'Publikasikan Undangan',
                'desc' => 'Terbitkan undangan agar siap dibagikan ke WhatsApp.',
                'done' => $hasPublished,
                'url' => $hasEvent ? route('app.events.show', $firstEvent) : route('app.events.create'),
                'cta' => $hasPublished ? 'Sudah Terbit' : 'Terbitkan',
            ],
        ];

        $completedCount = collect($steps)->where('done', true)->count();

        return view('app.dashboard', [
            'tenant' => $tenant,
            'onboardingSteps' => $steps,
            'onboardingCompleted' => $completedCount,
            'onboardingTotal' => count($steps),
        ]);
    }
}

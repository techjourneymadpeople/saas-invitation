<?php

namespace App\Jobs;

use App\Enums\GuestImportStatus;
use App\Models\GuestImport;
use App\Models\Tenant;
use App\Services\GuestImportService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessGuestImportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $guestImportId,
        public readonly int $tenantId,
    ) {}

    public function handle(GuestImportService $importService, TenantContext $tenantContext): void
    {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            return;
        }

        $previousTenant = $tenantContext->get();
        $tenantContext->set($tenant);

        try {
            $import = GuestImport::where('tenant_id', $this->tenantId)->find($this->guestImportId);
            if (! $import || $import->status === GuestImportStatus::Completed) {
                return;
            }

            $importService->processImport($import);
        } finally {
            $tenantContext->set($previousTenant);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Gagal memproses import tamu pada queue.', [
            'guest_import_id' => $this->guestImportId,
            'tenant_id' => $this->tenantId,
            'error' => $exception->getMessage(),
        ]);

        // Gunakan withoutGlobalScopes karena method failed() dipanggil di luar konteks HTTP tenant aktif
        GuestImport::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantId)
            ->where('id', $this->guestImportId)
            ->update([
                'status' => GuestImportStatus::Failed->value,
                'completed_at' => now(),
            ]);
    }
}

<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;

    protected bool $impersonating = false;

    /**
     * Tetapkan tenant yang sedang aktif pada request/proses saat ini.
     */
    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Ambil model tenant aktif saat ini.
     */
    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    /**
     * Ambil ID tenant aktif saat ini.
     */
    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function setImpersonating(bool $impersonating): void
    {
        $this->impersonating = $impersonating;
    }

    public function isImpersonating(): bool
    {
        return $this->impersonating;
    }

    /**
     * Hapus konteks tenant aktif.
     */
    public function clear(): void
    {
        $this->tenant = null;
        $this->impersonating = false;
    }
}

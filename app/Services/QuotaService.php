<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\QuotaExceededException;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\MediaFile;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Template;
use App\Support\TenantContext;

class QuotaService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function resolveTenantId(?int $tenantId = null): int
    {
        $resolved = $tenantId ?? $this->tenantContext->id();

        if ($resolved === null) {
            throw new QuotaExceededException('Konteks tenant aktif tidak ditemukan.');
        }

        return $resolved;
    }

    public function resolveActivePlan(?int $tenantId = null): ?Plan
    {
        $resolvedTenantId = $this->resolveTenantId($tenantId);

        // Ambil langganan aktif milik tenant secara eksplisit agar aman dipakai di controller maupun queue job
        $subscription = Subscription::withoutGlobalScopes()
            ->where('tenant_id', $resolvedTenantId)
            ->active()
            ->with('plan')
            ->latest('id')
            ->first();

        if ($subscription?->plan && $subscription->plan->is_active) {
            return $subscription->plan;
        }

        return Plan::active()
            ->where('price', 0)
            ->orderBy('id')
            ->first()
            ?? Plan::active()->orderBy('price')->orderBy('id')->first();
    }

    public function activeEventCount(?int $tenantId = null): int
    {
        $resolvedTenantId = $this->resolveTenantId($tenantId);

        return Event::withoutGlobalScopes()
            ->where('tenant_id', $resolvedTenantId)
            ->whereNotIn('status', [EventStatus::Expired->value, EventStatus::Archived->value])
            ->count();
    }

    public function eventGuestCount(Event $event): int
    {
        return Guest::withoutGlobalScopes()
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->count();
    }

    public function usedMediaBytes(?int $tenantId = null): int
    {
        $resolvedTenantId = $this->resolveTenantId($tenantId);

        return (int) MediaFile::withoutGlobalScopes()
            ->where('tenant_id', $resolvedTenantId)
            ->sum('size_bytes');
    }

    public function ensureCanCreateEvent(?int $tenantId = null): void
    {
        $plan = $this->resolveActivePlan($tenantId);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $maxEvents = $plan->limit('max_events');
        if ($maxEvents === null || (int) $maxEvents < 0) {
            return;
        }

        $current = $this->activeEventCount($tenantId);
        if ($current >= (int) $maxEvents) {
            throw new QuotaExceededException(
                "Kuota acara aktif paket '{$plan->name}' sudah penuh ({$current}/{$maxEvents}). Silakan tingkatkan paket Anda."
            );
        }
    }

    public function ensureCanAddGuests(Event $event, int $additionalCount = 1): void
    {
        if ($additionalCount <= 0) {
            return;
        }

        $plan = $this->resolveActivePlan((int) $event->tenant_id);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $maxGuests = $plan->limit('max_guests_per_event');
        if ($maxGuests === null || (int) $maxGuests < 0) {
            return;
        }

        $current = $this->eventGuestCount($event);
        if (($current + $additionalCount) > (int) $maxGuests) {
            throw new QuotaExceededException(
                "Kuota tamu per acara paket '{$plan->name}' terlampaui ({$current}/{$maxGuests}). Silakan tingkatkan paket Anda."
            );
        }
    }

    public function remainingGuestQuota(Event $event): ?int
    {
        $plan = $this->resolveActivePlan((int) $event->tenant_id);
        if (! $plan) {
            return 0;
        }

        $maxGuests = $plan->limit('max_guests_per_event');
        if ($maxGuests === null || (int) $maxGuests < 0) {
            return null;
        }

        return max(0, (int) $maxGuests - $this->eventGuestCount($event));
    }

    public function ensureCanUploadMedia(int $incomingBytes, ?int $tenantId = null): void
    {
        $plan = $this->resolveActivePlan($tenantId);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $maxMediaMb = $plan->limit('max_media_mb');
        if ($maxMediaMb === null || (int) $maxMediaMb < 0) {
            return;
        }

        $maxBytes = (int) $maxMediaMb * 1024 * 1024;
        $usedBytes = $this->usedMediaBytes($tenantId);

        if (($usedBytes + max(0, $incomingBytes)) > $maxBytes) {
            throw new QuotaExceededException(
                "Kapasitas penyimpanan media paket '{$plan->name}' ({$maxMediaMb} MB) tidak mencukupi. Silakan tingkatkan paket Anda."
            );
        }
    }

    public function ensureCanUseTemplate(Template $template, ?int $tenantId = null): void
    {
        if (! $template->is_premium) {
            return;
        }

        $plan = $this->resolveActivePlan($tenantId);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $allowed = (bool) $plan->limit('premium_templates', false);
        if (! $allowed) {
            throw new QuotaExceededException(
                "Template premium '{$template->name}' hanya tersedia pada paket berbayar. Silakan tingkatkan paket Anda."
            );
        }
    }

    public function ensureCanUseQrCheckin(?int $tenantId = null): void
    {
        $plan = $this->resolveActivePlan($tenantId);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $allowed = (bool) $plan->limit('qr_checkin', false);
        if (! $allowed) {
            throw new QuotaExceededException(
                "Fitur QR Check-in tidak tersedia pada paket '{$plan->name}'. Silakan tingkatkan paket Anda."
            );
        }
    }

    public function ensureCanUseAiGeneration(Invitation $invitation): void
    {
        $plan = $this->resolveActivePlan((int) $invitation->tenant_id);
        if (! $plan) {
            throw new QuotaExceededException('Paket langganan belum tersedia. Hubungi administrator.');
        }

        $maxAi = $plan->limit('ai_generations_per_invitation');
        if ($maxAi === null || (int) $maxAi < 0) {
            return;
        }

        $used = (int) $invitation->ai_generations_used;
        if ($used >= (int) $maxAi) {
            throw new QuotaExceededException(
                "Kuota generate/revisi AI paket '{$plan->name}' untuk undangan ini sudah habis ({$used}/{$maxAi}). Silakan tingkatkan paket Anda."
            );
        }
    }

    public function remainingAiGenerations(Invitation $invitation): ?int
    {
        $plan = $this->resolveActivePlan((int) $invitation->tenant_id);
        if (! $plan) {
            return 0;
        }

        $maxAi = $plan->limit('ai_generations_per_invitation');
        if ($maxAi === null || (int) $maxAi < 0) {
            return null;
        }

        return max(0, (int) $maxAi - (int) $invitation->ai_generations_used);
    }
}

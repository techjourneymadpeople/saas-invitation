<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestImport;
use App\Notifications\GuestRetentionWarningNotification;
use App\Settings\SystemSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EventRetentionService
{
    public function __construct(
        protected SystemSettings $systemSettings,
    ) {}

    /**
     * Jalankan penandaan acara kedaluwarsa, notifikasi pra-hapus, dan pembersihan data tamu.
     *
     * @return array{expired_events: int, warned_events: int, purged_events: int, purged_guests: int}
     */
    public function run(): array
    {
        $now = now();
        $expiredCount = $this->markExpiredEvents($now);
        $warnedCount = 0;
        $purgedEventsCount = 0;
        $purgedGuestsCount = 0;
        $warningDays = max(0, (int) $this->systemSettings->guest_retention_warning_days);

        // Command scheduler berjalan lintas tenant sehingga memakai withoutGlobalScopes() dengan filter tenant_id eksplisit di tiap query anak
        Event::withoutGlobalScopes()
            ->with('tenant.owner')
            ->whereNull('guests_purged_at')
            ->where(function ($query) use ($now): void {
                $query->where('status', EventStatus::Expired->value)
                    ->orWhere(function ($q) use ($now): void {
                        $q->whereNotNull('ends_at')->where('ends_at', '<=', $now);
                    })
                    ->orWhere(function ($q) use ($now): void {
                        $q->whereNotNull('expires_at')->where('expires_at', '<=', $now);
                    });
            })
            ->chunkById(100, function ($events) use ($now, $warningDays, &$warnedCount, &$purgedEventsCount, &$purgedGuestsCount): void {
                foreach ($events as $event) {
                    $referenceDate = $event->ends_at ?? $event->expires_at;
                    if (! $referenceDate) {
                        continue;
                    }

                    $retentionDays = $this->resolveRetentionDays($event);
                    $purgeAt = $referenceDate->copy()->addDays($retentionDays);
                    $warnAt = $purgeAt->copy()->subDays($warningDays);

                    // Hitung tamu dengan tenant_id eksplisit
                    $guestCount = Guest::withoutGlobalScopes()
                        ->withTrashed()
                        ->where('tenant_id', $event->tenant_id)
                        ->where('event_id', $event->id)
                        ->count();

                    if ($guestCount === 0) {
                        if ($now->greaterThanOrEqualTo($purgeAt)) {
                            $event->forceFill(['guests_purged_at' => $now])->save();
                        }

                        continue;
                    }

                    // Kirim notifikasi ke pemilik tenant sebelum data tamu dihapus
                    if ($event->retention_notified_at === null && $now->greaterThanOrEqualTo($warnAt)) {
                        $owner = $event->tenant?->owner;
                        if ($owner) {
                            $owner->notify(new GuestRetentionWarningNotification($event, $purgeAt, $guestCount));
                        }

                        $event->forceFill(['retention_notified_at' => $now])->save();
                        $warnedCount++;

                        continue;
                    }

                    // Hapus data tamu jika sudah melewati masa retensi dan pemilik sudah dinotifikasi
                    if ($event->retention_notified_at !== null && $now->greaterThanOrEqualTo($purgeAt)) {
                        $deleted = $this->purgeEventGuests($event);
                        $purgedEventsCount++;
                        $purgedGuestsCount += $deleted;
                    }
                }
            });

        return [
            'expired_events' => $expiredCount,
            'warned_events' => $warnedCount,
            'purged_events' => $purgedEventsCount,
            'purged_guests' => $purgedGuestsCount,
        ];
    }

    /**
     * Tandai acara yang sudah melewati expires_at atau ends_at sebagai expired.
     */
    protected function markExpiredEvents(CarbonInterface $now): int
    {
        // Scheduler platform menandai acara kedaluwarsa lintas tenant secara eksplisit
        return Event::withoutGlobalScopes()
            ->whereNotIn('status', [EventStatus::Expired->value, EventStatus::Archived->value])
            ->where(function ($query) use ($now): void {
                $query->where(function ($q) use ($now): void {
                    $q->whereNotNull('expires_at')->where('expires_at', '<=', $now);
                })->orWhere(function ($q) use ($now): void {
                    $q->whereNull('expires_at')
                        ->whereNotNull('ends_at')
                        ->where('ends_at', '<=', $now);
                });
            })
            ->update(['status' => EventStatus::Expired->value]);
    }

    /**
     * Ambil masa retensi (hari) dari pengaturan paket/tenant atau SystemSettings.
     */
    public function resolveRetentionDays(Event $event): int
    {
        $tenantRetention = $event->tenant?->branding['retention_days'] ?? null;
        if (is_numeric($tenantRetention) && (int) $tenantRetention > 0) {
            return (int) $tenantRetention;
        }

        return max(1, (int) $this->systemSettings->guest_retention_days);
    }

    /**
     * Hapus permanen data tamu dan berkas import terkait untuk satu acara dengan tenant_id eksplisit.
     */
    protected function purgeEventGuests(Event $event): int
    {
        return DB::transaction(function () use ($event): int {
            $deletedGuests = Guest::withoutGlobalScopes()
                ->withTrashed()
                ->where('tenant_id', $event->tenant_id)
                ->where('event_id', $event->id)
                ->forceDelete();

            $imports = GuestImport::withoutGlobalScopes()
                ->where('tenant_id', $event->tenant_id)
                ->where('event_id', $event->id)
                ->get();

            foreach ($imports as $import) {
                if (! empty($import->file_path) && Storage::disk('local')->exists($import->file_path)) {
                    Storage::disk('local')->delete($import->file_path);
                }
                $import->delete();
            }

            $event->forceFill(['guests_purged_at' => now()])->save();

            return $deletedGuests;
        });
    }
}

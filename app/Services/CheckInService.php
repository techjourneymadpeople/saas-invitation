<?php

namespace App\Services;

use App\Enums\CheckInMethod;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\Guest;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckInService
{
    public const CANCEL_WINDOW_SECONDS = 120;

    public function __construct(
        protected GuestQrService $qrService,
        protected TenantContext $tenantContext,
    ) {}

    public function authorizeOperator(User $user, Event $event): void
    {
        $tenantId = $this->tenantContext->id();
        if ($tenantId === null || (int) $event->tenant_id !== $tenantId) {
            abort(404);
        }

        if (! $user->canAny(['checkin-access', 'checkin-scan', 'event-access'])) {
            abort(403, 'Anda tidak memiliki izin akses fitur check-in.');
        }

        if (
            $user->hasRole('checkin-operator')
            && ! $user->hasAnyRole(['tenant-owner', 'tenant-staff', 'super-admin'])
            && ! $event->operators()->where('users.id', $user->id)->exists()
        ) {
            abort(403, 'Anda belum ditugaskan sebagai operator pada acara ini.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function processCheckIn(
        Event $event,
        User $operator,
        array $input,
        bool $allowConflictResolution = false,
    ): array {
        $clientUuid = trim((string) ($input['client_uuid'] ?? ''));
        if ($clientUuid === '') {
            $clientUuid = Str::uuid()->toString();
        }

        $sessionId = (int) ($input['event_session_id'] ?? 0);
        $session = EventSession::where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->find($sessionId);

        if (! $session) {
            return [
                'status' => 'invalid',
                'message' => 'Sesi acara tidak valid untuk acara ini.',
            ];
        }

        $method = CheckInMethod::tryFrom((string) ($input['method'] ?? 'qr')) ?? CheckInMethod::Qr;
        $guest = $this->resolveGuest($event, $method, $input);

        if (! $guest) {
            return [
                'status' => 'invalid',
                'message' => 'Kode QR atau data tamu tidak valid untuk acara ini.',
            ];
        }

        $checkedAt = ! empty($input['checked_at'])
            ? Carbon::parse((string) $input['checked_at'])
            : now();

        $paxIn = max(1, (int) ($input['pax_in'] ?? $guest->pax ?? 1));
        $deviceLabel = isset($input['device_label']) ? mb_substr((string) $input['device_label'], 0, 120) : null;
        $note = isset($input['note']) ? mb_substr((string) $input['note'], 0, 500) : null;

        return DB::transaction(function () use (
            $event,
            $session,
            $guest,
            $operator,
            $method,
            $paxIn,
            $checkedAt,
            $clientUuid,
            $deviceLabel,
            $note,
            $allowConflictResolution,
        ): array {
            // Idempotensi penuh berdasarkan client_uuid
            $existingByUuid = CheckIn::where('event_id', $event->id)
                ->where('client_uuid', $clientUuid)
                ->first();

            if ($existingByUuid) {
                return [
                    'status' => 'success',
                    'idempotent' => true,
                    'message' => 'Check-in sudah tersinkron sebelumnya.',
                    'guest' => $this->formatGuest($guest),
                    'check_in' => $this->formatCheckIn($existingByUuid, $guest),
                ];
            }

            $existingForSession = CheckIn::where('event_session_id', $session->id)
                ->where('guest_id', $guest->id)
                ->lockForUpdate()
                ->first();

            if ($existingForSession) {
                // Resolusi konflik offline: perangkat dengan checked_at paling awal menang
                if ($allowConflictResolution && $checkedAt->lt($existingForSession->checked_at)) {
                    $existingForSession->update([
                        'operator_id' => $operator->id,
                        'method' => $method,
                        'pax_in' => $paxIn,
                        'checked_at' => $checkedAt,
                        'received_at' => now(),
                        'client_uuid' => $clientUuid,
                        'device_label' => $deviceLabel,
                        'note' => $note,
                    ]);

                    return [
                        'status' => 'success',
                        'resolved_conflict' => true,
                        'message' => 'Check-in lebih awal menang dalam sinkronisasi offline.',
                        'guest' => $this->formatGuest($guest),
                        'check_in' => $this->formatCheckIn($existingForSession, $guest),
                    ];
                }

                return [
                    'status' => 'duplicate',
                    'message' => 'Tamu sudah melakukan check-in pada '.$existingForSession->checked_at->format('H:i:s').'.',
                    'existing_checked_at' => $existingForSession->checked_at->toIso8601String(),
                    'guest' => $this->formatGuest($guest),
                    'check_in' => $this->formatCheckIn($existingForSession, $guest),
                ];
            }

            $checkIn = CheckIn::create([
                'tenant_id' => $event->tenant_id,
                'event_id' => $event->id,
                'event_session_id' => $session->id,
                'guest_id' => $guest->id,
                'operator_id' => $operator->id,
                'method' => $method,
                'pax_in' => $paxIn,
                'checked_at' => $checkedAt,
                'received_at' => now(),
                'client_uuid' => $clientUuid,
                'device_label' => $deviceLabel,
                'note' => $note,
            ]);

            return [
                'status' => 'success',
                'message' => 'Check-in berhasil dicatat.',
                'guest' => $this->formatGuest($guest),
                'check_in' => $this->formatCheckIn($checkIn, $guest),
            ];
        });
    }

    /**
     * Sinkronisasi batch offline (diurutkan berdasarkan checked_at paling awal agar pemenang konsisten).
     *
     * @param  list<array<string, mixed>>  $scans
     * @return array{results: list<array<string, mixed>>, summary: array{synced: int, duplicate: int, invalid: int}}
     */
    public function syncBatch(Event $event, User $operator, array $scans): array
    {
        usort($scans, function (array $a, array $b): int {
            $tA = strtotime((string) ($a['checked_at'] ?? 'now')) ?: 0;
            $tB = strtotime((string) ($b['checked_at'] ?? 'now')) ?: 0;

            return $tA <=> $tB;
        });

        $results = [];
        $summary = ['synced' => 0, 'duplicate' => 0, 'invalid' => 0];

        foreach ($scans as $scan) {
            $res = $this->processCheckIn($event, $operator, $scan, allowConflictResolution: true);
            $results[] = array_merge($res, [
                'client_uuid' => (string) ($scan['client_uuid'] ?? ''),
            ]);

            if ($res['status'] === 'success') {
                $summary['synced']++;
            } elseif ($res['status'] === 'duplicate') {
                $summary['duplicate']++;
            } else {
                $summary['invalid']++;
            }
        }

        return [
            'results' => $results,
            'summary' => $summary,
        ];
    }

    public function cancelCheckIn(Event $event, CheckIn $checkIn, User $operator, string $reason): void
    {
        if ((int) $checkIn->event_id !== (int) $event->id) {
            abort(404);
        }

        if ($checkIn->received_at->diffInSeconds(now()) > self::CANCEL_WINDOW_SECONDS) {
            throw new RuntimeException('Pembatalan check-in hanya diperbolehkan dalam 2 menit setelah pemindaian.');
        }

        $guestName = $checkIn->guest?->name ?? 'Tamu';
        $guestId = $checkIn->guest_id;

        activity('check_ins')
            ->performedOn($event)
            ->causedBy($operator)
            ->withProperties([
                'tenant_id' => $event->tenant_id,
                'event_id' => $event->id,
                'guest_id' => $guestId,
                'guest_name' => $guestName,
                'event_session_id' => $checkIn->event_session_id,
                'reason' => $reason,
            ])
            ->log("Membatalkan check-in tamu '{$guestName}': {$reason}");

        $checkIn->delete();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function resolveGuest(Event $event, CheckInMethod $method, array $input): ?Guest
    {
        if ($method === CheckInMethod::Qr) {
            $payload = (string) ($input['qr_payload'] ?? '');
            $code = $this->qrService->verifyPayload($payload);
            if ($code === null) {
                return null;
            }

            return Guest::with('category')
                ->where('tenant_id', $event->tenant_id)
                ->where('event_id', $event->id)
                ->where('code', $code)
                ->first();
        }

        $guestId = (int) ($input['guest_id'] ?? 0);
        if ($guestId <= 0) {
            return null;
        }

        return Guest::with('category')
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->find($guestId);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatGuest(Guest $guest): array
    {
        $guest->loadMissing('category');

        return [
            'id' => $guest->id,
            'name' => $guest->name,
            'category' => $guest->category?->name ?? 'Umum',
            'pax' => $guest->pax,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatCheckIn(CheckIn $checkIn, Guest $guest): array
    {
        return [
            'id' => $checkIn->id,
            'guest_id' => $guest->id,
            'guest_name' => $guest->name,
            'category' => $guest->category?->name ?? 'Umum',
            'pax' => $guest->pax,
            'pax_in' => $checkIn->pax_in,
            'method' => $checkIn->method->value,
            'checked_at' => $checkIn->checked_at->toIso8601String(),
            'checked_at_formatted' => $checkIn->checked_at->format('H:i:s'),
            'received_at' => $checkIn->received_at->toIso8601String(),
            'can_cancel' => $checkIn->received_at->diffInSeconds(now()) <= self::CANCEL_WINDOW_SECONDS,
        ];
    }
}

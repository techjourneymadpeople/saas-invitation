<?php

namespace App\Http\Controllers\Api;

use App\Enums\EventStatus;
use App\Enums\RsvpStatus;
use App\Enums\WishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePublicRsvpRequest;
use App\Http\Requests\Api\StorePublicWishRequest;
use App\Models\EventSession;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\Wish;
use App\Notifications\NewRsvpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicInvitationInteractionController extends Controller
{
    public function storeRsvp(StorePublicRsvpRequest $request, string $slug): JsonResponse
    {
        $invitation = $this->resolvePublishedInvitation($slug);
        if (! $invitation) {
            return response()->json(['message' => 'Undangan tidak ditemukan atau tidak aktif.'], 404);
        }

        $validated = $request->validated();
        $guest = $this->resolveGuest($invitation, $validated['guest_code'] ?? null);

        $sessionIds = [];
        if (! empty($validated['session_ids'])) {
            $requestedSessionIds = array_values(array_unique(array_map('intval', $validated['session_ids'])));
            // Pastikan semua session_id benar-benar milik event undangan ini
            $sessionIds = EventSession::withoutGlobalScopes()
                ->where('tenant_id', $invitation->tenant_id)
                ->where('event_id', $invitation->event_id)
                ->whereIn('id', $requestedSessionIds)
                ->pluck('id')
                ->all();

            if (count($sessionIds) !== count($requestedSessionIds)) {
                return response()->json([
                    'message' => 'Sesi acara tidak valid untuk undangan ini.',
                    'errors' => [
                        'session_ids' => ['Terdapat sesi acara yang tidak valid.'],
                    ],
                ], 422);
            }
        }

        $status = RsvpStatus::from($validated['status']);
        $pax = $status === RsvpStatus::Declined ? 0 : (int) ($validated['pax'] ?? 1);

        $rsvp = Rsvp::create([
            'tenant_id' => $invitation->tenant_id,
            'event_id' => $invitation->event_id,
            'invitation_id' => $invitation->id,
            'guest_id' => $guest?->id,
            'guest_name' => $validated['guest_name'],
            'status' => $status,
            'pax' => $pax,
            'session_ids' => $sessionIds,
            'note' => $validated['note'] ?? null,
            'ip_hash' => hash('sha256', (string) $request->ip()),
        ]);

        if ($owner = $invitation->event?->tenant?->owner) {
            $owner->notify(new NewRsvpNotification($rsvp));
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Terima kasih, konfirmasi kehadiran Anda telah tersimpan.',
            'rsvp' => [
                'id' => $rsvp->id,
                'status' => $rsvp->status->value,
                'pax' => $rsvp->pax,
            ],
        ], 201);
    }

    public function indexWishes(Request $request, string $slug): JsonResponse
    {
        $invitation = $this->resolvePublishedInvitation($slug);
        if (! $invitation) {
            return response()->json(['message' => 'Undangan tidak ditemukan atau tidak aktif.'], 404);
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 10)));

        // Hanya kembalikan ucapan berstatus approved tanpa membocorkan data pribadi tamu lain
        $wishes = Wish::withoutGlobalScopes()
            ->where('tenant_id', $invitation->tenant_id)
            ->where('invitation_id', $invitation->id)
            ->where('status', WishStatus::Approved->value)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'data' => collect($wishes->items())->map(fn (Wish $wish) => [
                'id' => $wish->id,
                'author_name' => $wish->author_name,
                'message' => $wish->message,
                'created_at_human' => $wish->created_at?->diffForHumans() ?? '',
            ])->values(),
            'current_page' => $wishes->currentPage(),
            'last_page' => $wishes->lastPage(),
        ]);
    }

    public function storeWish(StorePublicWishRequest $request, string $slug): JsonResponse
    {
        $invitation = $this->resolvePublishedInvitation($slug);
        if (! $invitation) {
            return response()->json(['message' => 'Undangan tidak ditemukan atau tidak aktif.'], 404);
        }

        $validated = $request->validated();
        $ipHash = hash('sha256', (string) $request->ip());

        // Proteksi spam sederhana: cegah kiriman pesan identik berulang dari IP yang sama dalam 5 menit
        $isDuplicateSpam = Wish::withoutGlobalScopes()
            ->where('tenant_id', $invitation->tenant_id)
            ->where('invitation_id', $invitation->id)
            ->where('ip_hash', $ipHash)
            ->where('message', $validated['message'])
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();

        if ($isDuplicateSpam) {
            return response()->json([
                'message' => 'Ucapan yang sama baru saja dikirim. Mohon tunggu beberapa saat.',
            ], 422);
        }

        $guest = $this->resolveGuest($invitation, $validated['guest_code'] ?? null);

        Wish::create([
            'tenant_id' => $invitation->tenant_id,
            'event_id' => $invitation->event_id,
            'invitation_id' => $invitation->id,
            'guest_id' => $guest?->id,
            'author_name' => $validated['author_name'],
            'message' => $validated['message'],
            'status' => WishStatus::Pending,
            'ip_hash' => $ipHash,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Ucapan Anda telah diterima dan menunggu moderasi.',
        ], 201);
    }

    protected function resolvePublishedInvitation(string $slug): ?Invitation
    {
        // Endpoint publik mencari undangan terbit berdasarkan slug unik global lintas tenant
        $invitation = Invitation::withoutGlobalScopes()
            ->with(['event.tenant.owner'])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if (! $invitation || ! $invitation->event) {
            return null;
        }

        $event = $invitation->event;
        if (
            in_array($event->status, [EventStatus::Archived, EventStatus::Expired], true)
            || ($event->expires_at !== null && $event->expires_at->isPast())
        ) {
            return null;
        }

        return $invitation;
    }

    protected function resolveGuest(Invitation $invitation, ?string $guestCode): ?Guest
    {
        $code = trim((string) $guestCode);
        if ($code === '') {
            return null;
        }

        // Pencocokan kode tamu dikunci ke tenant_id & event_id undangan ini
        return Guest::withoutGlobalScopes()
            ->where('tenant_id', $invitation->tenant_id)
            ->where('event_id', $invitation->event_id)
            ->where('code', $code)
            ->first();
    }
}

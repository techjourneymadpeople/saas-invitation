<?php

namespace App\Notifications;

use App\Models\Rsvp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewRsvpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Rsvp $rsvp,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusLabel = $this->rsvp->status->label();

        return [
            'title' => "Konfirmasi RSVP Baru ({$statusLabel})",
            'message' => "{$this->rsvp->guest_name} mengonfirmasi: {$statusLabel} ({$this->rsvp->pax} pax).",
            'type' => 'info',
            'action_url' => route('app.events.interactions.index', $this->rsvp->event_id),
            'action_label' => 'Lihat RSVP',
            'event_id' => $this->rsvp->event_id,
            'tenant_id' => $this->rsvp->tenant_id,
            'rsvp_id' => $this->rsvp->id,
        ];
    }
}

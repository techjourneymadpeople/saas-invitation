<?php

namespace App\Notifications;

use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GuestRetentionWarningNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Event $event,
        public readonly CarbonInterface $purgeAt,
        public readonly int $guestCount,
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
        return [
            'title' => "Data Tamu Acara '{$this->event->name}' Akan Dihapus",
            'message' => "Sebanyak {$this->guestCount} data tamu pada acara '{$this->event->name}' akan dihapus sesuai kebijakan retensi pada {$this->purgeAt->format('d M Y H:i')}. Silakan ekspor data tamu sebelum tanggal tersebut.",
            'type' => 'warning',
            'action_url' => route('app.events.guests.index', $this->event),
            'action_label' => 'Ekspor Data Tamu',
            'event_id' => $this->event->id,
            'tenant_id' => $this->event->tenant_id,
        ];
    }
}

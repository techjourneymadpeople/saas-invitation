<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewLeadNotification extends Notification
{
    use Queueable;

    public Lead $lead;

    /**
     * Create a new notification instance.
     */
    public function __construct(Lead $lead)
    {
        $this->lead = $lead;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $company = $this->lead->company ? " dari {$this->lead->company}" : '';

        return [
            'title' => 'Prospek Baru Diterima!',
            'message' => "Prospek baru diterima dari {$this->lead->name}{$company} mengenai '{$this->lead->subject}'.",
            'type' => 'success',
            'lead_id' => $this->lead->id,
            'action_url' => route('admin.leads.index', ['search' => $this->lead->email]),
            'action_label' => 'Lihat Prospek',
            'icon' => 'lead',
        ];
    }
}

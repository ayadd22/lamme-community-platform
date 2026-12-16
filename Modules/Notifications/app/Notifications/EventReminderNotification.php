<?php

namespace Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class EventReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private int $registrationId,
        private int $eventId,
        private string $eventTitle,
        private string $startsAt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'event_reminder',
            'registration_id' => $this->registrationId,
            'event_id' => $this->eventId,
            'event_title' => $this->eventTitle,
            'starts_at' => $this->startsAt,
            'message' => "Reminder: {$this->eventTitle} starts within 24 hours.",
        ];
    }
}

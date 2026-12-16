<?php

namespace Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;


class WaitlistPromotedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private int $registrationId,
        private int $eventId
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'waitlist_promoted',
            'registration_id' => $this->registrationId,
            'event_id' => $this->eventId,
            'message' => 'You have been moved from the waitlist to confirmed.',
        ];
    }
}

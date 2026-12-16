<?php

namespace Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class RegistrationConfirmedNotification extends Notification implements ShouldQueue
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
            'type' => 'registration_confirmed',
            'registration_id' => $this->registrationId,
            'event_id' => $this->eventId,
            'message' => 'Your event registration has been confirmed.',
        ];
    }
}

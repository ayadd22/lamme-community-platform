<?php

namespace Modules\Notifications\Listeners;

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Modules\Notifications\Notifications\RegistrationConfirmedNotification;
use Modules\Registrations\Events\RegistrationConfirmed;

class SendRegistrationConfirmation
{
    public function handle(RegistrationConfirmed $event): void
    {
        $user = User::find($event->userId);

        if (! $user) {
            return;
        }

        Notification::send(
            $user,
            new RegistrationConfirmedNotification(
                $event->registrationId,
                $event->eventId
            )
        );
    }
}

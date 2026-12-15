<?php

namespace Modules\Notifications\Listeners;

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Modules\Notifications\Notifications\WaitlistPromotedNotification;
use Modules\Registrations\Events\WaitlistPromoted;

class SendWaitlistPromotion
{
    public function handle(WaitlistPromoted $event): void
    {
        $user = User::find($event->userId);

        if (! $user) {
            return;
        }

        Notification::send(
            $user,
            new WaitlistPromotedNotification(
                $event->registrationId,
                $event->eventId
            )
        );
    }
}

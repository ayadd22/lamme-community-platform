<?php

namespace Modules\Notifications\Listeners;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Events\Events\EventCancelled;
use Modules\Notifications\Notifications\EventCancelledNotification;

class SendEventCancellation
{
    public function handle(EventCancelled $event): void
    {
        $userIds = DB::table('registrations')
            ->where('event_id', $event->eventId)
            ->whereIn('status', ['confirmed', 'waitlisted'])
            ->pluck('user_id');

        $users = User::whereIn('id', $userIds)->get();

        Notification::send(
            $users,
            new EventCancelledNotification($event->eventId)
        );
    }
}

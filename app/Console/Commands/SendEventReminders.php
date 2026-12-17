<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Notifications\Notifications\EventReminderNotification;
use Modules\Registrations\Enums\RegistrationStatus;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send reminders for events starting within 24 hours';

    public function handle(): int
    {
        if (! config('notifications.enabled', true)) {
            $this->info('Notifications are disabled. No reminders sent.');

            return self::SUCCESS;
        }

        $events = Event::query()
            ->where('status', EventStatus::PUBLISHED)
            ->whereBetween('starts_at', [now(), now()->addHours(24)])
            ->with('registrations.user')
            ->get();

        $sent = 0;

        foreach ($events as $event) {
            foreach ($event->registrations as $registration) {
                if (
                    $registration->status !== RegistrationStatus::CONFIRMED ||
                    ! $registration->user
                ) {
                    continue;
                }

                $alreadyReminded = DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $registration->user_id)
                    ->where('data->type', 'event_reminder')
                    ->where('data->registration_id', $registration->id)
                    ->where('data->event_id', $event->id)
                    ->exists();

                if ($alreadyReminded) {
                    continue;
                }

                $registration->user->notifyNow(
                    new EventReminderNotification(
                        registrationId: $registration->id,
                        eventId: $event->id,
                        eventTitle: $event->title,
                        startsAt: $event->starts_at->toISOString(),
                    )
                );

                $sent++;
            }
        }

        $this->info("Event reminders sent: {$sent}");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Services\RegistrationService;

class CompleteExpiredEvents extends Command
{
    protected $signature = 'events:complete-expired';

    protected $description = 'Complete ended events and mark confirmed registrations as absent';

    public function handle(RegistrationService $registrationService): int
    {
        $events = Event::query()
            ->where('status', EventStatus::PUBLISHED)
            ->where('ends_at', '<=', now())
            ->with('registrations')
            ->get();

        $completed = 0;
        $markedAbsent = 0;

        foreach ($events as $event) {
            foreach ($event->registrations as $registration) {
                if ($registration->status !== RegistrationStatus::CONFIRMED) {
                    continue;
                }

                $registrationService->markAbsent(
                    $event->id,
                    $registration->user_id
                );

                $markedAbsent++;
            }

            $event->update([
                'status' => EventStatus::COMPLETED,
            ]);

            $completed++;
        }

        $this->info("Events completed: {$completed}");
        $this->info("Registrations marked absent: {$markedAbsent}");

        return self::SUCCESS;
    }
}

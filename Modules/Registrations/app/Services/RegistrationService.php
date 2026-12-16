<?php

namespace Modules\Registrations\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Events\Enums\EventStatus;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Models\Registration;
use Modules\Shared\Contracts\EventRegistrationGatewayInterface;
use Modules\Shared\Contracts\EventPublisherInterface;

class RegistrationService
{
    public function __construct(
        private EventRegistrationGatewayInterface $eventGateway,
        private EventPublisherInterface $eventPublisher,
    ) {}



    public function register(int $eventId, int $userId): Registration
    {
        $shouldPublishConfirmation = false;

        $registration = DB::transaction(function () use (
            $eventId,
            $userId,
            &$shouldPublishConfirmation
        ) {
            $event = $this->eventGateway->lockForRegistration($eventId);

            if (! $event) {
                throw ValidationException::withMessages([
                    'event' => 'Event not found.',
                ]);
            }

            if ($event->status !== EventStatus::PUBLISHED) {
                throw ValidationException::withMessages([
                    'event' => 'This event is not available for registration.',
                ]);
            }

            if ($event->starts_at->isPast()) {
                throw ValidationException::withMessages([
                    'event' => 'Registration for this event is closed.',
                ]);
            }

            $existing = Registration::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status !== RegistrationStatus::CANCELLED) {
                return $existing;
            }

            $reservedSeats = Registration::query()
                ->where('event_id', $eventId)
                ->whereIn('status', [
                    RegistrationStatus::CONFIRMED->value,
                    RegistrationStatus::ATTENDED->value,
                ])
                ->count();

            $isFull = $event->capacity !== null
                && $reservedSeats >= $event->capacity;

            $status = $isFull
                ? RegistrationStatus::WAITLISTED
                : RegistrationStatus::CONFIRMED;

            $waitlistPosition = $status === RegistrationStatus::WAITLISTED
                ? ((int) Registration::query()
                    ->where('event_id', $eventId)
                    ->max('waitlist_position')) + 1
                : null;

            $data = [
                'status' => $status,
                'check_in_code' => $status === RegistrationStatus::CONFIRMED
                    ? (string) Str::uuid()
                    : null,
                'checked_in_at' => null,
                'waitlist_position' => $waitlistPosition,
            ];

            if ($existing) {
                $existing->fill($data);
                $existing->created_at = now();
                $existing->save();

                $registration = $existing->refresh();
            } else {
                $registration = Registration::create([
                    'event_id' => $eventId,
                    'user_id' => $userId,
                    ...$data,
                ]);
            }

            $shouldPublishConfirmation = $status === RegistrationStatus::CONFIRMED;

            return $registration;
        });

        if ($shouldPublishConfirmation) {
            $this->eventPublisher->publish(
                new RegistrationConfirmed(
                    $registration->id,
                    $eventId,
                    $userId,
                )
            );
        }

        return $registration;
    }


    public function cancel(int $eventId, int $userId): Registration
    {
        return DB::transaction(function () use ($eventId, $userId) {
            $event = $this->eventGateway->lockForRegistration($eventId);

            if (! $event) {
                throw ValidationException::withMessages([
                    'event' => 'Event not found.',
                ]);
            }

            $registration = Registration::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $registration || $registration->status === RegistrationStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'registration' => 'No active registration found.',
                ]);
            }

            if (in_array($registration->status, [
                RegistrationStatus::ATTENDED,
                RegistrationStatus::ABSENT,
            ], true)) {
                throw ValidationException::withMessages([
                    'registration' => 'An attended or absent registration cannot be cancelled.',
                ]);
            }

            $wasConfirmed = $registration->status === RegistrationStatus::CONFIRMED;

            $registration->update([
                'status' => RegistrationStatus::CANCELLED,
                'check_in_code' => null,
                'waitlist_position' => null,
            ]);

            if ($wasConfirmed) {
                $this->promoteNextWaitlisted($eventId);
            }

            return $registration->refresh();
        });
    }

    private function promoteNextWaitlisted(int $eventId): void
    {
        $next = Registration::query()
            ->where('event_id', $eventId)
            ->where('status', RegistrationStatus::WAITLISTED->value)
            ->orderBy('waitlist_position')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $next) {
            return;
        }

        $next->update([
            'status' => RegistrationStatus::CONFIRMED,
            'check_in_code' => (string) Str::uuid(),
            'waitlist_position' => null,
        ]);

        $registrationId = $next->id;
        $userId = $next->user_id;

        DB::afterCommit(function () use ($registrationId, $eventId, $userId) {
            $this->eventPublisher->publish(
                new WaitlistPromoted(
                    $registrationId,
                    $eventId,
                    $userId,
                )
            );
        });
    }


    public function checkIn(string $checkInCode): Registration
    {
        return DB::transaction(function () use ($checkInCode) {
            $registration = Registration::query()
                ->where('check_in_code', $checkInCode)
                ->first();

            if (! $registration) {
                throw ValidationException::withMessages([
                    'check_in_code' => 'Invalid or already used check-in code.',
                ]);
            }

            $this->eventGateway->lockForRegistration($registration->event_id);

            $registration = Registration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $registration ||
                $registration->check_in_code !== $checkInCode ||
                $registration->status !== RegistrationStatus::CONFIRMED
            ) {
                throw ValidationException::withMessages([
                    'check_in_code' => 'Invalid or already used check-in code.',
                ]);
            }

            $registration->update([
                'status' => RegistrationStatus::ATTENDED,
                'checked_in_at' => now(),
                'check_in_code' => null,
            ]);

            return $registration->refresh();
        });
    }


    public function markAbsent(int $eventId, int $userId): Registration
    {
        return DB::transaction(function () use ($eventId, $userId) {
            $event = $this->eventGateway->lockForRegistration($eventId);

            if (! $event) {
                throw ValidationException::withMessages([
                    'event' => 'Event not found.',
                ]);
            }

            $registration = Registration::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $registration || $registration->status !== RegistrationStatus::CONFIRMED) {
                throw ValidationException::withMessages([
                    'registration' => 'No confirmed registration found.',
                ]);
            }

            $registration->update([
                'status' => RegistrationStatus::ABSENT,
                'check_in_code' => null,
            ]);

            return $registration->refresh();
        });
    }
}

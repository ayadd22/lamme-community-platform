<?php

namespace Modules\Registrations\Events;

class WaitlistPromoted
{
    public function __construct(
        public readonly int $registrationId,
        public readonly int $eventId,
        public readonly int $userId,
    ) {}
}

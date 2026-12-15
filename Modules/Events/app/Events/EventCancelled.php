<?php

namespace Modules\Events\Events;

class EventCancelled
{
    public function __construct(
        public readonly int $eventId,
        public readonly int $communityId,
    ) {}
}

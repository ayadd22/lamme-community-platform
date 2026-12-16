<?php

namespace Modules\Events\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Events\Models\Event;
use Modules\Shared\Contracts\EventRegistrationGatewayInterface;

class EloquentEventRegistrationGateway implements EventRegistrationGatewayInterface
{
    public function findForRegistration(int $eventId): ?Model
    {
        return Event::find($eventId);
    }

    public function lockForRegistration(int $eventId): ?Model
    {
        return Event::query()
            ->whereKey($eventId)
            ->lockForUpdate()
            ->first();
    }
}

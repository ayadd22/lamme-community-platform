<?php

namespace Modules\Shared\Contracts;

use Illuminate\Database\Eloquent\Model;

interface EventRegistrationGatewayInterface
{
    public function findForRegistration(int $eventId): ?Model;

    public function lockForRegistration(int $eventId): ?Model;
}

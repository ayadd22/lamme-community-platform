<?php

namespace Modules\Shared\Contracts;

interface EventPublisherInterface
{
    public function publish(object $event): void;
}


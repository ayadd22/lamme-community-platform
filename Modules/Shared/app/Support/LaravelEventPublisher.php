<?php

namespace Modules\Shared\Support;

use Illuminate\Contracts\Events\Dispatcher;
use Modules\Shared\Contracts\EventPublisherInterface;

class LaravelEventPublisher implements EventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher
    ) {}

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}

<?php

namespace Tests\Unit;

use Illuminate\Contracts\Events\Dispatcher;
use Mockery;
use Modules\Shared\Support\LaravelEventPublisher;
use Tests\TestCase;

class LaravelEventPublisherTest extends TestCase
{
    public function test_it_dispatches_the_given_event(): void
    {
        $event = new \stdClass();

        $dispatcher = Mockery::mock(Dispatcher::class);

        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->with($event);

        $publisher = new LaravelEventPublisher($dispatcher);

        $publisher->publish($event);

        $this->assertTrue(true);
    }
}

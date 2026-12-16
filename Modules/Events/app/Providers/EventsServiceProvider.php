<?php

namespace Modules\Events\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Events\Models\Event;
use Modules\Events\Observers\EventObserver;
use Modules\Shared\Contracts\EventRegistrationGatewayInterface;
use Modules\Events\Support\EloquentEventRegistrationGateway;

class EventsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            EventRegistrationGatewayInterface::class,
            EloquentEventRegistrationGateway::class
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            __DIR__ . '/../../database/migrations'
        );

        Event::observe(EventObserver::class);
    }
}

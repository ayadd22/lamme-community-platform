<?php

namespace Modules\Events\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Events\Models\Event;
use Modules\Events\Observers\EventObserver;

class EventsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            __DIR__ . '/../../database/migrations'
        );

        Event::observe(EventObserver::class);
    }
}

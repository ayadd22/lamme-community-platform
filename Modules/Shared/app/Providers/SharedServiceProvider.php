<?php

namespace Modules\Shared\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Shared\Contracts\EventPublisherInterface;
use Modules\Shared\Support\LaravelEventPublisher;

class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            EventPublisherInterface::class,
            LaravelEventPublisher::class
        );
    }

    public function boot(): void
    {
        //
    }
}

<?php

namespace Modules\Registrations\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Observers\RegistrationObserver;

class RegistrationsServiceProvider extends ServiceProvider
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

        $this->loadRoutesFrom(
            __DIR__ . '/../../routes/api.php'
        );

        $this->loadRoutesFrom(
            __DIR__ . '/../../routes/web.php'
        );

        $this->loadViewsFrom(
            __DIR__ . '/../../resources/views',
            'registrations'
        );

        Registration::observe(RegistrationObserver::class);
    }
}

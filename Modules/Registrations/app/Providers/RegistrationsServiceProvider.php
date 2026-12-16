<?php

namespace Modules\Registrations\Providers;

use Illuminate\Support\ServiceProvider;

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
    }
}

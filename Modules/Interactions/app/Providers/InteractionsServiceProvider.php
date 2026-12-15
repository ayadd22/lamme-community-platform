<?php

namespace Modules\Interactions\Providers;

use Illuminate\Support\ServiceProvider;

class InteractionsServiceProvider extends ServiceProvider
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
    }
}

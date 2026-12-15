<?php

namespace Modules\Notifications\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Notifications\Listeners\SendRegistrationConfirmation;
use Modules\Notifications\Listeners\SendWaitlistPromotion;

class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/notifications.php',
            'notifications'
        );
    }

    public function boot(): void
    {
        if (! config('notifications.enabled')) {
            return;
        }

        $this->loadMigrationsFrom(
            __DIR__ . '/../../database/migrations'
        );



        Event::listen(
            RegistrationConfirmed::class,
            SendRegistrationConfirmation::class
        );

        Event::listen(
            WaitlistPromoted::class,
            SendWaitlistPromotion::class
        );


        Event::listen(
            \Modules\Events\Events\EventCancelled::class,
            \Modules\Notifications\Listeners\SendEventCancellation::class
        );
    }
}

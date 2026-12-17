<?php

namespace Tests\Feature\Notifications;

use App\Providers\ModulesServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Event;
use Modules\Notifications\Providers\NotificationsServiceProvider;
use Modules\Notifications\Listeners\SendRegistrationConfirmation;
use Modules\Notifications\Listeners\SendWaitlistPromotion;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Shared\Providers\SharedServiceProvider;
use Tests\TestCase;

class NotificationModuleTest extends TestCase
{
    public function test_notifications_provider_is_not_registered_when_module_is_disabled(): void
    {
        $originalApp = Application::getInstance();

        try {
            $app = new Application(base_path());

            Application::setInstance($app);

            $app->instance('config', new Repository([
                'modules' => [
                    'enabled' => ['Shared'],
                ],
            ]));

            $provider = new ModulesServiceProvider($app);
            $provider->register();

            $loadedProviders = $app->getLoadedProviders();

            $this->assertArrayHasKey(
                SharedServiceProvider::class,
                $loadedProviders
            );

            $this->assertArrayNotHasKey(
                NotificationsServiceProvider::class,
                $loadedProviders
            );
        } finally {
            Application::setInstance($originalApp);
        }
    }

    public function test_notification_listeners_are_not_registered_when_notifications_are_disabled(): void
    {
        config(['notifications.enabled' => false]);

        $dispatcher = $this->app->make('events');

        $listenersBefore = $dispatcher->getRawListeners();

        $provider = new NotificationsServiceProvider($this->app);
        $provider->register();
        $provider->boot();

        $listenersAfter = $dispatcher->getRawListeners();

        $this->assertSame(
            $listenersBefore,
            $listenersAfter
        );
    }
}

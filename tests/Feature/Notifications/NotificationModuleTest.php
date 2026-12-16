<?php

namespace Tests\Feature\Notifications;

use App\Providers\ModulesServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Config\Repository;
use Modules\Notifications\Providers\NotificationsServiceProvider;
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
}

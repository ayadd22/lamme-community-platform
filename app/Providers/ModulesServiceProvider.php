<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $enabledModules = config('modules.enabled', []);

        $providers = glob(
            base_path('Modules/*/app/Providers/*ServiceProvider.php')
        ) ?: [];

        foreach ($providers as $providerFile) {
            $module = basename(
                dirname(dirname(dirname($providerFile)))
            );

            if (! in_array($module, $enabledModules, true)) {
                continue;
            }

            $providerName = basename($providerFile, '.php');

            require_once $providerFile;

            $providerClass = "Modules\\{$module}\\Providers\\{$providerName}";

            $this->app->register($providerClass);
        }
    }

    public function boot(): void
    {
        $enabledModules = config('modules.enabled', []);

        foreach ($enabledModules as $module) {
            $modulePath = base_path("Modules/{$module}");

            $routesPath = $modulePath . '/routes';

            if (is_dir($routesPath)) {
                foreach (glob($routesPath . '/*.php') ?: [] as $routeFile) {
                    $middleware = basename($routeFile, '.php') === 'api'
                        ? 'api'
                        : 'web';

                    Route::middleware($middleware)->group($routeFile);
                }
            }

            $viewsPath = $modulePath . '/resources/views';

            if (is_dir($viewsPath)) {
                $this->loadViewsFrom(
                    $viewsPath,
                    strtolower($module)
                );
            }
        }
    }
}

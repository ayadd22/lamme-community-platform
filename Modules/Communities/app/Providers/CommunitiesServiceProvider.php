<?php

namespace Modules\Communities\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Communities\Models\Community;
use Modules\Communities\Policies\CommunityPolicy;
use Modules\Communities\Services\DatabaseCommunityMembershipChecker;
use Modules\Shared\Contracts\CommunityMembershipCheckerInterface;

class CommunitiesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            CommunityMembershipCheckerInterface::class,
            DatabaseCommunityMembershipChecker::class
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            __DIR__ . '/../../database/migrations'
        );

        Gate::policy(Community::class, CommunityPolicy::class);
    }
}

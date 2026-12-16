<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use App\Models\User;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Blade::directive('datetime', function ($expression) {
            return "<?php echo ($expression) ? \Carbon\Carbon::parse($expression)->format('Y-m-d H:i') : ''; ?>";
        });

        Blade::if('organizer', function () {
            $user = Auth::user();

            return $user instanceof User
                && $user->ownedCommunities()->exists();
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(
                $request->user()?->id ?: $request->ip()
            );
        });
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizer
{
    public function handle(Request $request, Closure $next): Response
    {
        $isOrganizer = $request->user()
            ->communityMemberships()
            ->where('role', 'organizer')
            ->exists();

        abort_unless($isOrganizer, 403);

        return $next($request);
    }
}

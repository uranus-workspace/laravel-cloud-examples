<?php

namespace App\Http\Middleware;

use App\Support\CurrentTeam;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTeam
{
    public function __construct(private CurrentTeam $team) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Only requests that name a team set it. Under PHP-FPM every request
        // starts with a fresh object, so the others see null. Under Octane a
        // singleton keeps the last value: see AppServiceProvider.
        if ($request->hasHeader('X-Team')) {
            $this->team->slug = $request->header('X-Team');
        }

        return $next($request);
    }
}

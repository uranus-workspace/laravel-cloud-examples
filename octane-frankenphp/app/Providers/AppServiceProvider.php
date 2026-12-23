<?php

namespace App\Providers;

use App\Support\CurrentTeam;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped() gives each request its own CurrentTeam, also under Octane.
        // The other two values exist for the README's leak test.
        match (config('app.team_binding')) {
            'singleton', 'warm' => $this->app->singleton(CurrentTeam::class),
            default => $this->app->scoped(CurrentTeam::class),
        };
    }

    public function boot(): void
    {
        // Resolving a singleton at boot puts it in the application that
        // Octane copies for every request, so all requests share it.
        if (config('app.team_binding') === 'warm') {
            $this->app->make(CurrentTeam::class);
        }
    }
}

<?php

namespace App\Providers;

use App\Support\CurrentTeam;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped() gives each request its own CurrentTeam, also under Octane.
        // TEAM_BINDING=singleton reproduces the leak described in the README.
        if (config('app.team_binding') === 'singleton') {
            $this->app->singleton(CurrentTeam::class);
        } else {
            $this->app->scoped(CurrentTeam::class);
        }
    }
}

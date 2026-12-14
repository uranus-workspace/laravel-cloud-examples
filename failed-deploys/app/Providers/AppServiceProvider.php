<?php

namespace App\Providers;

use App\Support\PaymentGateway;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn () => new PaymentGateway(
            (string) config('services.payments.key'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Refuse to serve web traffic without a payments key, so a missing
        // variable fails loudly instead of on the first checkout. Console
        // commands such as migrations still run.
        if ($this->app->isProduction() && ! $this->app->runningInConsole() && blank(config('services.payments.key'))) {
            throw new RuntimeException('PAYMENTS_KEY is not set.');
        }
    }
}

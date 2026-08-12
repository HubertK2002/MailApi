<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Resend\Client as ResendClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Współdzielony klient Resend, budowany z klucza API w config/services.php.
        $this->app->singleton(ResendClient::class, function () {
            // Uwaga: SDK rejestruje GLOBALNĄ klasę \Resend (namespace root), więc
            // odwołujemy się do niej przez \Resend, nie Resend\Resend.
            return \Resend::client(config('services.resend.key') ?? '');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

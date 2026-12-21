<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dibaca dari config (bukan env() langsung) agar tetap berlaku setelah `php artisan optimize`.
        $trustedProxies = trim(config('security.trusted_proxies', ''));

        if ($trustedProxies !== '') {
            TrustProxies::at($trustedProxies);
        }
    }
}

<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Paksa HTTPS hanya jika bukan environment lokal, atau jika APP_URL
        // memang sudah https. Dengan begitu `php artisan serve` (http://127.0.0.1:8000)
        // tetap berjalan normal, sementara deploy di Render (production + https)
        // tetap menggunakan URL/aset HTTPS.
        $isLocal = $this->app->environment('local');
        $appUrlIsHttps = str_starts_with((string) config('app.url'), 'https://');

        if (! $isLocal || $appUrlIsHttps) {
            URL::forceScheme('https');
        }
    }
}

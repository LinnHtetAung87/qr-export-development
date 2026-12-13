<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrap();

        // Behind Render's HTTPS proxy, asset() otherwise generates http://
        // URLs that browsers block as mixed content (unstyled pages).
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}

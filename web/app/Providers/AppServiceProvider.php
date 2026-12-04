<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Emailed links (password reset, verification) must never use a Host header the visitor chose.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
        }
    }
}

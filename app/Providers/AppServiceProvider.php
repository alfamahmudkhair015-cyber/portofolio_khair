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
        // Semua URL yang dibuat Laravel (asset(), url(), route()) memakai https:// di production
        // agar tidak terjadi "mixed content" yang diblokir browser.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}

<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The images of the captcha are requested as /captcha/{config}, and the
        // answer to the last one counts: no other, easier kind can be chosen.
        // Set before the package registers its routes while booting.
        Route::pattern('config', 'default');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

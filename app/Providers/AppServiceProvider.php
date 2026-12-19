<?php

namespace App\Providers;

use App\Services\WahaClient;
use App\Services\WhatsappSessionService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WahaClient::class);
        $this->app->singleton(WhatsappSessionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

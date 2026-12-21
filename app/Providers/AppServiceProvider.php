<?php

namespace App\Providers;

use App\Services\BankSync\BankSyncService;
use App\Services\BankSync\CategoryMatcherService;
use App\Services\BankSync\Drivers\GenericJsonDriver;
use App\Services\BankSync\Drivers\TochkaDriver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BankSyncService::class, function ($app) {
            return new BankSyncService(
                categoryMatcher: $app->make(CategoryMatcherService::class),
                drivers: [
                    'tochka'       => new TochkaDriver(),
                    'generic_json' => new GenericJsonDriver(),
                ]
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
         if (config('app.force_https')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }
}

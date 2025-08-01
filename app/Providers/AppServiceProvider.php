<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\StripePaymentSplitService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register the Stripe Payment Split Service
        $this->app->singleton(StripePaymentSplitService::class, function ($app) {
            return new StripePaymentSplitService();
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
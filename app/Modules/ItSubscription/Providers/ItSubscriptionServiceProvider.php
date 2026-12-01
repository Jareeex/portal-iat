<?php

namespace App\Modules\ItSubscription\Providers;

use Illuminate\Support\ServiceProvider;

class ItSubscriptionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/database/migrations');
        $this->loadViewsFrom($base.'/resources/views', 'it-subscription');
        $this->loadRoutesFrom($base.'/routes/it-subscriptions.php');
    }
}

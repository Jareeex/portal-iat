<?php

namespace App\Modules\Allowance\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AllowanceServiceProvider extends ServiceProvider
{
    private function base(string $path = ''): string
    {
        return dirname(__DIR__).($path ? '/'.$path : '');
    }

    public function register(): void
    {
        $this->mergeConfigFrom($this->base('config/allowance.php'), 'allowance');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom($this->base('database/migrations'));
        $this->loadRoutesFrom($this->base('routes/allowance.php'));

        // Default: ikut Gate 'hr.manage' dari modul HR (kalau ada), kalau tidak pakai $user->isHrAdmin().
        // Define ulang 'allowance.manage' di AppServiceProvider kalau mau role sendiri (mis. finance).
        if (! Gate::has('allowance.manage')) {
            Gate::define('allowance.manage', function ($user) {
                $gate = Gate::forUser($user);

                return $gate->has('hr.manage')
                    ? $gate->allows('hr.manage')
                    : (method_exists($user, 'isHrAdmin') && $user->isHrAdmin());
            });
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([$this->base('config/allowance.php') => config_path('allowance.php')], 'allowance-config');
        }
    }
}

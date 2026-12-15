<?php

use App\Modules\Allowance\Providers\AllowanceServiceProvider;
use App\Modules\Fis\Providers\FisServiceProvider;
use App\Modules\Hr\Providers\HrServiceProvider;
use App\Modules\ItAsset\Providers\ItAssetServiceProvider;
use App\Modules\ItSubscription\Providers\ItSubscriptionServiceProvider;
use App\Modules\ItTickets\Providers\ItTicketsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    HrServiceProvider::class,
    AllowanceServiceProvider::class,
    FisServiceProvider::class,
    ItAssetServiceProvider::class,
    ItSubscriptionServiceProvider::class,
    AppServiceProvider::class,
    ItTicketsServiceProvider::class,
];

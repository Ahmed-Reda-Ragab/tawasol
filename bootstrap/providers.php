<?php

declare(strict_types=1);

use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Workspace\Providers\WorkspaceServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    BillingServiceProvider::class,
    WorkspaceServiceProvider::class,
    AppServiceProvider::class,
    FortifyServiceProvider::class,
];

<?php

declare(strict_types=1);

use App\Modules\Workspace\Providers\WorkspaceServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    WorkspaceServiceProvider::class,
    AppServiceProvider::class,
    FortifyServiceProvider::class,
];

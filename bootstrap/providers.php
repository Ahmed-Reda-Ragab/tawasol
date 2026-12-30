<?php

declare(strict_types=1);

use App\Modules\Analytics\Providers\AnalyticsServiceProvider;
use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Catalog\Providers\CatalogServiceProvider;
use App\Modules\Content\Providers\ContentServiceProvider;
use App\Modules\Crm\Providers\CrmServiceProvider;
use App\Modules\Directory\Providers\DirectoryServiceProvider;
use App\Modules\Invitations\Providers\InvitationsServiceProvider;
use App\Modules\Media\Providers\MediaServiceProvider;
use App\Modules\Notifications\Providers\NotificationsServiceProvider;
use App\Modules\Platform\Providers\PlatformServiceProvider;
use App\Modules\Profile\Providers\ProfileServiceProvider;
use App\Modules\Reviews\Providers\ReviewsServiceProvider;
use App\Modules\Sites\Providers\SitesServiceProvider;
use App\Modules\Workspace\Providers\WorkspaceServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AnalyticsServiceProvider::class,
    BillingServiceProvider::class,
    CatalogServiceProvider::class,
    ContentServiceProvider::class,
    CrmServiceProvider::class,
    DirectoryServiceProvider::class,
    InvitationsServiceProvider::class,
    MediaServiceProvider::class,
    NotificationsServiceProvider::class,
    PlatformServiceProvider::class,
    ProfileServiceProvider::class,
    ReviewsServiceProvider::class,
    SitesServiceProvider::class,
    WorkspaceServiceProvider::class,
    AppServiceProvider::class,
    FortifyServiceProvider::class,
];

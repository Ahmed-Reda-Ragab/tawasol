<?php

declare(strict_types=1);

namespace App\Modules\Crm\Providers;

use App\Modules\Crm\Contracts\ContactIntents;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\Services\ContactIntentLog;
use App\Modules\Crm\Services\FormIntake;
use Illuminate\Support\ServiceProvider;

/**
 * CRM module: form submissions, contacts, leads and their activities (plan §6).
 */
class CrmServiceProvider extends ServiceProvider
{
    /**
     * Scoped like CurrentWorkspace, which the intake depends on, so a long-running
     * worker never keeps one request's workspace for the next.
     */
    public function register(): void
    {
        $this->app->scoped(Intake::class, FormIntake::class);
        $this->app->scoped(ContactIntents::class, ContactIntentLog::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Crm\Providers;

use App\Modules\Crm\Console\PurgeSpamCommand;
use App\Modules\Crm\Console\SendDueFollowUpsCommand;
use App\Modules\Crm\Contracts\AppointmentReader;
use App\Modules\Crm\Contracts\ContactIntents;
use App\Modules\Crm\Contracts\FollowUps;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\ContactIntentLog;
use App\Modules\Crm\Services\CrmWorkspaceExport;
use App\Modules\Crm\Services\EloquentAppointmentReader;
use App\Modules\Crm\Services\EloquentFollowUps;
use App\Modules\Crm\Services\EloquentLeadInsights;
use App\Modules\Crm\Services\EloquentLeadReader;
use App\Modules\Crm\Services\FormIntake;
use App\Modules\Crm\Services\SpamFolder;
use App\Modules\Crm\Services\SubmissionFilesExport;
use App\Modules\Workspace\Contracts\WorkspaceExportFiles;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View as ViewFactory;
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
        $this->app->singleton(LeadReader::class, EloquentLeadReader::class);
        $this->app->singleton(AppointmentReader::class, EloquentAppointmentReader::class);
        $this->app->singleton(LeadInsights::class, EloquentLeadInsights::class);
        $this->app->singleton(FollowUps::class, EloquentFollowUps::class);
        $this->app->tag([CrmWorkspaceExport::class], WorkspaceExportSection::TAG);
        $this->app->tag([SubmissionFilesExport::class], WorkspaceExportFiles::TAG);
    }

    /**
     * The dashboard navigation shows how many leads are still new and how many
     * appointment requests wait for an answer, and the CRM's own tabs how many
     * submissions wait in the spam folder. Tags name the records they sit on by
     * these aliases (P3-07). Held spam is purged every day (P3-08); due follow-ups
     * are looked for every five minutes (P3-05).
     */
    public function boot(): void
    {
        Relation::morphMap([
            'lead' => Lead::class,
            'contact' => Contact::class,
            'form_submission' => FormSubmission::class,
        ]);

        ViewFactory::composer('partials.app.sidebar', static function (View $view): void {
            $inWorkspace = app(CurrentWorkspace::class)->has();

            $view->with('newLeadsCount', $inWorkspace ? Lead::query()->where('status', LeadStatus::New)->count() : 0);
            $view->with('requestedAppointmentsCount', $inWorkspace ? Appointment::query()->where('status', AppointmentStatus::Requested)->count() : 0);
        });

        ViewFactory::composer('leads.partials.crm-nav', static function (View $view): void {
            $view->with('spamCount', app(CurrentWorkspace::class)->has() ? app(SpamFolder::class)->count() : 0);
        });

        if ($this->app->runningInConsole()) {
            $this->commands([PurgeSpamCommand::class, SendDueFollowUpsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(PurgeSpamCommand::class)->dailyAt('03:15')->withoutOverlapping();
            $schedule->command(SendDueFollowUpsCommand::class)->everyFiveMinutes()->withoutOverlapping();
        });
    }
}

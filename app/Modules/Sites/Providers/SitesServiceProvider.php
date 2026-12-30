<?php

declare(strict_types=1);

namespace App\Modules\Sites\Providers;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Contracts\FormProtection;
use App\Modules\Sites\Contracts\LiveWebsites;
use App\Modules\Sites\Contracts\OnboardingStatus;
use App\Modules\Sites\Contracts\PublishedWebsites;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Modules\Sites\Contracts\WebsiteList;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Presets\Presets;
use App\Modules\Sites\Sections\AboutSection;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Sections\CallbackSection;
use App\Modules\Sites\Sections\CertificationsSection;
use App\Modules\Sites\Sections\ConsultationSection;
use App\Modules\Sites\Sections\ContactSection;
use App\Modules\Sites\Sections\CtaSection;
use App\Modules\Sites\Sections\CustomContentSection;
use App\Modules\Sites\Sections\EducationSection;
use App\Modules\Sites\Sections\ExperienceSection;
use App\Modules\Sites\Sections\FaqSection;
use App\Modules\Sites\Sections\FeaturesSection;
use App\Modules\Sites\Sections\GallerySection;
use App\Modules\Sites\Sections\HeroSection;
use App\Modules\Sites\Sections\HeroSliderSection;
use App\Modules\Sites\Sections\LocationsSection;
use App\Modules\Sites\Sections\LogosSection;
use App\Modules\Sites\Sections\PortfolioSection;
use App\Modules\Sites\Sections\PricingSection;
use App\Modules\Sites\Sections\ProcessSection;
use App\Modules\Sites\Sections\ProjectsSection;
use App\Modules\Sites\Sections\ReviewsSection;
use App\Modules\Sites\Sections\ServiceRequestSection;
use App\Modules\Sites\Sections\ServicesSection;
use App\Modules\Sites\Sections\SkillsSection;
use App\Modules\Sites\Sections\SocialSection;
use App\Modules\Sites\Sections\StatsSection;
use App\Modules\Sites\Sections\TeamSection;
use App\Modules\Sites\Sections\TestimonialsSection;
use App\Modules\Sites\Sections\WhatsappSection;
use App\Modules\Sites\Services\CurrentWebsite;
use App\Modules\Sites\Services\EloquentLiveWebsites;
use App\Modules\Sites\Services\EloquentOnboardingStatus;
use App\Modules\Sites\Services\EloquentPublishedWebsites;
use App\Modules\Sites\Services\EloquentWebsiteDirectory;
use App\Modules\Sites\Services\EloquentWebsiteList;
use App\Modules\Sites\Services\EloquentWebsiteModeration;
use App\Modules\Sites\Services\FormSchemas;
use App\Modules\Sites\Services\ImageSet;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SignedFormProtection;
use App\Modules\Sites\Services\SitesWorkspaceExport;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Themes\Themes;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Privacy\IpHash;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sites module: websites, pages, sections, presets, themes and rendering (plan §5).
 */
class SitesServiceProvider extends ServiceProvider
{
    /**
     * The section types websites can use, in the order the editor offers them.
     *
     * @var list<class-string<SectionType>>
     */
    public const array SECTION_TYPES = [
        HeroSection::class,
        AboutSection::class,
        ServicesSection::class,
        ContactSection::class,
        SocialSection::class,
        FeaturesSection::class,
        StatsSection::class,
        CtaSection::class,
        FaqSection::class,
        GallerySection::class,
        PortfolioSection::class,
        TestimonialsSection::class,
        ReviewsSection::class,
        LogosSection::class,
        CallbackSection::class,
        ServiceRequestSection::class,
        ConsultationSection::class,
        AppointmentSection::class,
        WhatsappSection::class,
        ExperienceSection::class,
        EducationSection::class,
        SkillsSection::class,
        ProjectsSection::class,
        CertificationsSection::class,
        PricingSection::class,
        CustomContentSection::class,
        ProcessSection::class,
        TeamSection::class,
        HeroSliderSection::class,
        LocationsSection::class,
    ];

    public function register(): void
    {
        $this->app->singleton(SectionRegistry::class, function (Application $app): SectionRegistry {
            $registry = new SectionRegistry;

            foreach (self::SECTION_TYPES as $type) {
                $registry->register($app->make($type));
            }

            return $registry;
        });

        $this->app->singleton(ThemeRegistry::class, static function (): ThemeRegistry {
            $registry = new ThemeRegistry;

            foreach (Themes::all() as $theme) {
                $registry->register($theme);
            }

            return $registry;
        });

        $this->app->singleton(PresetRegistry::class, function (Application $app): PresetRegistry {
            $registry = new PresetRegistry($app->make(SectionRegistry::class));

            foreach (Presets::all() as $preset) {
                $registry->register($preset);
            }

            return $registry;
        });

        $this->app->scoped(ImageSet::class);
        $this->app->scoped(FormSchemas::class);
        $this->app->singleton(WebsiteDirectory::class, EloquentWebsiteDirectory::class);
        $this->app->singleton(WebsiteList::class, EloquentWebsiteList::class);
        $this->app->singleton(WebsiteModeration::class, EloquentWebsiteModeration::class);
        $this->app->bind(LiveWebsites::class, EloquentLiveWebsites::class);
        $this->app->bind(FormProtection::class, SignedFormProtection::class);
        $this->app->bind(PublishedWebsites::class, EloquentPublishedWebsites::class);
        $this->app->bind(OnboardingStatus::class, EloquentOnboardingStatus::class);
        $this->app->tag([SitesWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    /**
     * Also gives every dashboard page the workspace's suspended websites, for the
     * banner that tells the owner (P1-20).
     */
    public function boot(): void
    {
        $this->callAfterResolving(Entitlements::class, static function (Entitlements $entitlements): void {
            $entitlements->meterUsing('websites.max', static fn (): int => Website::query()->count());
            $entitlements->meterUsing('websites.published.max', static fn (): int => Website::query()
                ->where('status', WebsiteStatus::Published)
                ->whereNotNull('published_version_id')
                ->count());
        });

        RateLimiter::for('website-media', static fn (Request $request): Limit => Limit::perMinute(30)
            ->by((string) $request->user()?->getAuthIdentifier()));

        $this->publicLimits();

        ViewFactory::composer('partials.app.website-switcher', static function (View $view): void {
            $workspace = app(CurrentWorkspace::class)->get();

            if ($workspace === null) {
                $view->with('switcher', null);

                return;
            }

            $websites = Website::query()->orderBy('name')->get(['id', 'workspace_id', 'name', 'updated_at']);

            $view->with('switcher', [
                'websites' => $websites,
                'current' => app(CurrentWebsite::class)->pick($websites),
                'canCreate' => app(Entitlements::class)->for($workspace)->remaining('websites.max') !== 0,
            ]);
        });

        ViewFactory::composer('partials.app.suspension-banner', static function (View $view): void {
            $view->with('suspendedWebsites', app(CurrentWorkspace::class)->has()
                ? Website::query()->where('status', WebsiteStatus::Suspended)->orderBy('name')->get(['id', 'name', 'suspended_message'])
                : new Collection);
        });

        Relation::morphMap([
            'website' => Website::class,
            'website_page' => WebsitePage::class,
            'page_section' => PageSection::class,
        ]);
    }

    /**
     * Rate limits of the public endpoints (P1-11, P1-44), per visitor (a hash of the IP) and
     * per website (its address), from config sites.forms.limits and sites.clicks. A refused
     * request gets 429 with a localized message, or the status page without JavaScript.
     * The CV download (P2-18) takes 20 a minute per visitor.
     */
    private function publicLimits(): void
    {
        $refuse = static fn (Request $request, array $headers): Response => app(PublicSitePage::class)->refuse($request, 'too_many', 429, $headers);

        RateLimiter::for('site-forms', static function (Request $request) use ($refuse): array {
            $visitor = (string) IpHash::of($request->ip());
            $website = (string) $request->route('site');

            return [
                Limit::perMinute((int) config('sites.forms.limits.visitor_per_minute', 6))->by('visitor:'.$visitor)->response($refuse),
                Limit::perHour((int) config('sites.forms.limits.visitor_per_hour', 30))->by('visitor-hour:'.$visitor)->response($refuse),
                Limit::perHour((int) config('sites.forms.limits.website_per_hour', 200))->by('website:'.$website)->response($refuse),
            ];
        });

        RateLimiter::for('site-clicks', static function (Request $request) use ($refuse): array {
            return [
                Limit::perMinute((int) config('sites.clicks.visitor_per_minute', 20))->by('visitor:'.IpHash::of($request->ip()))->response($refuse),
                Limit::perHour((int) config('sites.clicks.website_per_hour', 1000))->by('website:'.$request->route('site'))->response($refuse),
            ];
        });

        RateLimiter::for('site-downloads', static fn (Request $request): Limit => Limit::perMinute(20)
            ->by('visitor:'.IpHash::of($request->ip()))
            ->response($refuse));
    }
}

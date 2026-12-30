<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Http\Controllers\PublicSiteClickController;
use App\Modules\Sites\Http\Controllers\PublicSiteController;
use App\Modules\Sites\Http\Controllers\PublicSiteCvController;
use App\Modules\Sites\Http\Controllers\PublicSiteFallbackController;
use App\Modules\Sites\Http\Controllers\PublicSiteFormController;
use App\Modules\Sites\Http\Controllers\PublicSitePrivacyController;
use App\Modules\Sites\Http\Controllers\PublicSiteRobotsController;
use App\Modules\Sites\Http\Controllers\PublicSiteSitemapController;
use App\Modules\Sites\Http\Middleware\LimitPayload;
use Illuminate\Support\Facades\Route;

/*
 * Public websites (P1-10, plan §5.9) at /{site}, e.g. http://localhost:8000/sara, or
 * at {site}.{sites.domain} with SITES_ADDRESS=subdomain, e.g. http://sara.localhost:8000.
 *
 * bootstrap/app.php registers this file (after the app's routes, or before them on subdomains), named "sites.", in the
 * stateless "site" middleware group: no session, no cookies, no CSRF. Forms posted from
 * a public site go here too, above the catch-all, protected by their own anti-spam checks
 * and rate limits instead of CSRF (plan §6.2).
 */
Route::get('/robots.txt', PublicSiteRobotsController::class)->name('robots');
Route::get('/sitemap.xml', PublicSiteSitemapController::class)->name('sitemap');

// The form intake (P1-11) and the WhatsApp click counter (P1-44).
Route::post('/forms', [PublicSiteFormController::class, 'store'])
    ->middleware([LimitPayload::class.':forms', 'throttle:site-forms'])
    ->name('forms.store');
Route::post('/clicks', [PublicSiteClickController::class, 'store'])
    ->middleware([LimitPayload::class.':clicks', 'throttle:site-clicks'])
    ->name('clicks.store');

// The owner's CV in one language (P2-18), while the published website shows its Download CV button.
Route::get('/cv/{locale}', [PublicSiteCvController::class, 'show'])
    ->whereIn('locale', array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()))
    ->middleware('throttle:site-downloads')
    ->name('cv.show');

// The privacy notice every form links to (P4-11): the owner, how to reach them, and Tawasol's processor role.
Route::get('/privacy/{locale?}', [PublicSitePrivacyController::class, 'show'])
    ->whereIn('locale', array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()))
    ->name('privacy');

Route::get('/{locale?}', [PublicSiteController::class, 'show'])
    ->whereIn('locale', array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()))
    ->name('page');

Route::any('/{path}', PublicSiteFallbackController::class)->where('path', '.*')->name('fallback');

<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WorkspaceController as AdminWorkspaceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\DataController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\StorageController;
use App\Http\Controllers\TermsAcceptanceController;
use App\Http\Controllers\UiKitController;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Http\Middleware\UseLanguageFromQuery;
use App\Modules\Billing\Http\Controllers\Admin\BillingController as AdminBillingController;
use App\Modules\Billing\Http\Controllers\Admin\PaymentConfirmationController as AdminPaymentConfirmationController;
use App\Modules\Billing\Http\Controllers\Admin\PlanGrantController as AdminPlanGrantController;
use App\Modules\Billing\Http\Controllers\Admin\TrialController as AdminTrialController;
use App\Modules\Billing\Http\Controllers\Admin\WorkspaceBillingController as AdminWorkspaceBillingController;
use App\Modules\Billing\Http\Controllers\BillingController;
use App\Modules\Billing\Http\Controllers\CheckoutController;
use App\Modules\Billing\Http\Controllers\FakeCheckoutController;
use App\Modules\Billing\Http\Controllers\PaymentController;
use App\Modules\Billing\Http\Controllers\PaymentReceiptController;
use App\Modules\Billing\Http\Controllers\PlanController;
use App\Modules\Billing\Http\Controllers\PricingController;
use App\Modules\Billing\Http\Controllers\PublishedWebsitesController;
use App\Modules\Billing\Http\Controllers\SubscriptionController;
use App\Modules\Billing\Http\Controllers\TrialController;
use App\Modules\Catalog\Http\Controllers\ServiceController;
use App\Modules\Catalog\Http\Controllers\ServicePositionController;
use App\Modules\Content\Http\Controllers\HelpArticleController;
use App\Modules\Content\Http\Controllers\LegalPageController;
use App\Modules\Crm\Http\Controllers\AppointmentConfirmationController;
use App\Modules\Crm\Http\Controllers\AppointmentController;
use App\Modules\Crm\Http\Controllers\AppointmentProposalController;
use App\Modules\Crm\Http\Controllers\AppointmentStatusController;
use App\Modules\Crm\Http\Controllers\ContactController;
use App\Modules\Crm\Http\Controllers\ContactErasureController;
use App\Modules\Crm\Http\Controllers\ContactMergeController;
use App\Modules\Crm\Http\Controllers\ContactNoteController;
use App\Modules\Crm\Http\Controllers\ContactTagController;
use App\Modules\Crm\Http\Controllers\CrmExportController;
use App\Modules\Crm\Http\Controllers\FormExportController;
use App\Modules\Crm\Http\Controllers\LeadBoardController;
use App\Modules\Crm\Http\Controllers\LeadController;
use App\Modules\Crm\Http\Controllers\LeadDetailsController;
use App\Modules\Crm\Http\Controllers\LeadFileController;
use App\Modules\Crm\Http\Controllers\LeadFollowUpController;
use App\Modules\Crm\Http\Controllers\LeadNoteController;
use App\Modules\Crm\Http\Controllers\LeadTagController;
use App\Modules\Crm\Http\Controllers\NoteController;
use App\Modules\Crm\Http\Controllers\SpamBlockController;
use App\Modules\Crm\Http\Controllers\SpamController;
use App\Modules\Crm\Http\Controllers\TagController;
use App\Modules\Directory\Http\Controllers\Admin\DirectoryListingController as AdminDirectoryListingController;
use App\Modules\Directory\Http\Controllers\ExploreController;
use App\Modules\Directory\Http\Controllers\QuoteRequestController;
use App\Modules\Directory\Http\Controllers\WebsiteDirectoryListingController;
use App\Modules\Invitations\Http\Controllers\ColleagueInviteController;
use App\Modules\Notifications\Http\Controllers\NotificationDeliveryController;
use App\Modules\Notifications\Http\Controllers\NotificationDeliveryRetryController;
use App\Modules\Notifications\Http\Controllers\NotificationSettingsController;
use App\Modules\Notifications\Http\Controllers\TelegramChannelController;
use App\Modules\Notifications\Http\Controllers\TelegramConnectionController;
use App\Modules\Notifications\Http\Controllers\TelegramTestMessageController;
use App\Modules\Platform\Http\Controllers\AbuseReportController;
use App\Modules\Platform\Http\Controllers\Admin\AbuseReportController as AdminAbuseReportController;
use App\Modules\Platform\Http\Controllers\Admin\BetaInviteController as AdminBetaInviteController;
use App\Modules\Platform\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Modules\Platform\Http\Controllers\Admin\WaitlistController as AdminWaitlistController;
use App\Modules\Platform\Http\Controllers\Admin\WaitlistInvitationController as AdminWaitlistInvitationController;
use App\Modules\Platform\Http\Controllers\Admin\WebsiteController as AdminWebsiteController;
use App\Modules\Platform\Http\Controllers\Admin\WebsiteSuspensionController as AdminWebsiteSuspensionController;
use App\Modules\Platform\Http\Controllers\FeedbackController;
use App\Modules\Platform\Http\Controllers\WaitlistController;
use App\Modules\Profile\Http\Controllers\CertificationController;
use App\Modules\Profile\Http\Controllers\EducationController;
use App\Modules\Profile\Http\Controllers\ExperienceController;
use App\Modules\Profile\Http\Controllers\LocationController;
use App\Modules\Profile\Http\Controllers\ProfileController;
use App\Modules\Profile\Http\Controllers\ProfileCvController;
use App\Modules\Profile\Http\Controllers\ProfileItemPositionController;
use App\Modules\Profile\Http\Controllers\ProfilePhotoController;
use App\Modules\Profile\Http\Controllers\ProjectController;
use App\Modules\Profile\Http\Controllers\SkillController;
use App\Modules\Reviews\Http\Controllers\ClientReviewController;
use App\Modules\Reviews\Http\Controllers\ReviewController;
use App\Modules\Reviews\Http\Controllers\ReviewRequestController;
use App\Modules\Sites\Http\Controllers\CurrentWebsiteController;
use App\Modules\Sites\Http\Controllers\OnboardingController;
use App\Modules\Sites\Http\Controllers\SectionCopyController;
use App\Modules\Sites\Http\Controllers\SectionPositionController;
use App\Modules\Sites\Http\Controllers\SectionPreviewController;
use App\Modules\Sites\Http\Controllers\SectionUndoController;
use App\Modules\Sites\Http\Controllers\WebsiteAppointmentsController;
use App\Modules\Sites\Http\Controllers\WebsiteAutoReplyController;
use App\Modules\Sites\Http\Controllers\WebsiteController;
use App\Modules\Sites\Http\Controllers\WebsiteHeaderActionController;
use App\Modules\Sites\Http\Controllers\WebsiteLanguageController;
use App\Modules\Sites\Http\Controllers\WebsiteMediaController;
use App\Modules\Sites\Http\Controllers\WebsitePreviewController;
use App\Modules\Sites\Http\Controllers\WebsitePublicationController;
use App\Modules\Sites\Http\Controllers\WebsiteQrCodeController;
use App\Modules\Sites\Http\Controllers\WebsiteSectionController;
use App\Modules\Sites\Http\Controllers\WebsiteSeoController;
use App\Modules\Sites\Http\Controllers\WebsiteStyleController;
use App\Modules\Sites\Http\Controllers\WebsiteThemeController;
use App\Modules\Workspace\Http\Controllers\WorkspaceDeletionController;
use App\Modules\Workspace\Http\Controllers\WorkspaceExportController;
use Illuminate\Support\Facades\Route;

/*
 * Public pages, rate limited per IP (throttle:public-pages). ?lang= picks their language
 * (UseLanguageFromQuery). The home page sends signed-in users on to their dashboard, and
 * counts visits from the "Made with Tawasol" badge.
 */
Route::get('/', HomeController::class)->middleware(['guest', 'throttle:public-pages', UseLanguageFromQuery::class])->name('home');

Route::middleware(['throttle:public-pages', UseLanguageFromQuery::class])->group(function (): void {
    // Billing module: the public pricing page (P4-12), from the plans tables.
    Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');

    // Directory module: professionals who chose to be found, by category and governorate.
    Route::get('/explore/request', [QuoteRequestController::class, 'create'])->name('explore.quote.create');
    Route::get('/explore/{category?}/{governorate?}', [ExploreController::class, 'index'])
        ->whereIn('category', (array) config('directory.categories'))
        ->whereIn('governorate', (array) config('directory.governorates'))
        ->name('explore.index');

    // Content module: the help center (P4-12) and the legal pages (P4-11), drafts until reviewed.
    Route::get('/help', [HelpArticleController::class, 'index'])->name('help.index');
    Route::get('/help/{article}', [HelpArticleController::class, 'show'])->where('article', '[a-z0-9-]{1,60}')->name('help.show');
    Route::get('/legal/{document}', [LegalPageController::class, 'show'])->whereIn('document', ['terms', 'privacy', 'acceptable-use', 'data-processing'])->name('legal.show');
});

Route::post('/explore/request', [QuoteRequestController::class, 'store'])->middleware('throttle:quote-requests')->name('explore.quote.store');

Route::post('/locale', [LocaleController::class, 'update'])->middleware('throttle:public-pages')->name('locale.update');

Route::get('/ui-kit', UiKitController::class)->name('ui-kit');

// Platform module: "Report this site", linked from every public website's footer (P1-21). Open to anyone, rate limited.
Route::get('/report/{site}', [AbuseReportController::class, 'create'])->where('site', '[a-z0-9-]{3,40}')->middleware('throttle:public-pages')->name('abuse-reports.create');
Route::post('/report/{site}', [AbuseReportController::class, 'store'])->where('site', '[a-z0-9-]{3,40}')->middleware('throttle:abuse-reports')->name('abuse-reports.store');

// Reviews module: a client's own page behind the secret link they were sent.
Route::controller(ClientReviewController::class)->prefix('review/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->name('review.')->group(function (): void {
    Route::get('/', 'show')->middleware(['throttle:public-pages', UseLanguageFromQuery::class])->name('show');
    Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    Route::delete('/', 'destroy')->middleware('throttle:10,1')->name('destroy');
});

// Platform module: the private beta's waitlist (P2-16). In waitlist mode the sign-up page posts
// here instead of creating an account, then shows the thank-you page; in other modes both are a 404.
Route::middleware('guest')->group(function (): void {
    Route::post('/waitlist', [WaitlistController::class, 'store'])->middleware('throttle:waitlist')->name('waitlist.store');
    Route::get('/waitlist', [WaitlistController::class, 'show'])->middleware('throttle:public-pages')->name('waitlist.show');
});

// Agreeing to a new version of the terms (Q16), where EnsureTermsAccepted sends dashboard visits.
Route::middleware('auth')->group(function (): void {
    Route::get('/terms/acceptance', [TermsAcceptanceController::class, 'edit'])->name('terms.acceptance.edit');
    Route::put('/terms/acceptance', [TermsAcceptanceController::class, 'update'])->name('terms.acceptance.update');
});

/*
 * Owner dashboard: signed in, inside their workspace (SetCurrentWorkspace) and agreed to the
 * terms in force (EnsureTermsAccepted). Whoever does not agree can still export and delete.
 * Authentication screens and actions are registered by Fortify.
 */
Route::middleware(['auth', 'workspace', EnsureTermsAccepted::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile module: one professional profile per workspace.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

    // The profile's CV, one PDF per language (P2-18): the owner's download, upload and removal.
    Route::controller(ProfileCvController::class)->prefix('profile/cv')->name('profile.cv.')->whereIn('locale', array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()))->group(function (): void {
        Route::get('/{locale}', 'show')->name('show');
        Route::put('/{locale}', 'update')->name('update');
        Route::delete('/{locale}', 'destroy')->name('destroy');
    });

    // The profile's lists (P2-02) and locations with their working hours (P3-15), in the order websites show them; {collection} is a ProfileCollection.
    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::resource('experience', ExperienceController::class)->except('show');
        Route::resource('education', EducationController::class)->except('show');
        Route::resource('skills', SkillController::class)->except('show');
        Route::resource('projects', ProjectController::class)->except('show');
        Route::resource('certifications', CertificationController::class)->except('show');
        Route::resource('locations', LocationController::class)->except('show');
        Route::patch('/{collection}/{item}/position', [ProfileItemPositionController::class, 'update'])->name('items.position');
    });

    // Catalog module: the services offered, in the order websites show them.
    Route::resource('services', ServiceController::class)->except('show');
    Route::patch('/services/{service}/position', [ServicePositionController::class, 'update'])->name('services.position.update');

    // Crm module: the leads inbox with its filters and search (P3-01) and a lead's status change,
    // which the pipeline board (P3-02) also posts to. Spam makes no lead, so it never shows here.
    // The board is registered first, so "board" is never read as a lead id.
    Route::get('/leads/board', [LeadBoardController::class, 'index'])->name('leads.board');
    Route::resource('leads', LeadController::class)->only(['index', 'create', 'store', 'show', 'update']);
    Route::resource('contacts', ContactController::class)->only(['index', 'show', 'edit', 'update']);

    // Merging a duplicate into a contact (P3-03): pick and preview, then merge.
    Route::get('/contacts/{contact}/merge', [ContactMergeController::class, 'create'])->name('contacts.merge.create');
    Route::post('/contacts/{contact}/merge', [ContactMergeController::class, 'store'])->name('contacts.merge.store');

    // Tags (P3-07): managed on their own screen, set on a lead or a contact from its page.
    Route::resource('tags', TagController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('/leads/{lead}/tags', [LeadTagController::class, 'update'])->name('leads.tags.update');
    Route::put('/contacts/{contact}/tags', [ContactTagController::class, 'update'])->name('contacts.tags.update');

    // Reviews module: asking a won lead's client for a review, and publishing or hiding what they wrote.
    Route::post('/leads/{lead}/review-request', [ReviewRequestController::class, 'store'])->whereUlid('lead')->middleware('throttle:10,1')->name('leads.review-request.store');
    Route::resource('reviews', ReviewController::class)->only(['index', 'update']);

    // Invitations module: the workspace's link for colleagues, and what it brought.
    Route::get('/invites', [ColleagueInviteController::class, 'index'])->name('invites.index');

    // Notes (P3-04): written on a lead or a contact; only their author edits or deletes them.
    Route::post('/leads/{lead}/notes', [LeadNoteController::class, 'store'])->name('leads.notes.store');
    Route::post('/contacts/{contact}/notes', [ContactNoteController::class, 'store'])->name('contacts.notes.store');
    Route::resource('notes', NoteController::class)->only(['update', 'destroy']);

    // Crm module: appointment requests (P3-16): the list and one appointment, then the owner's
    // decisions: confirm with a time, propose another time, and the later statuses.
    Route::resource('appointments', AppointmentController::class)->only(['index', 'show']);
    Route::post('/appointments/{appointment}/confirmation', [AppointmentConfirmationController::class, 'store'])->name('appointments.confirmation.store');
    Route::post('/appointments/{appointment}/proposal', [AppointmentProposalController::class, 'store'])->name('appointments.proposal.store');
    Route::put('/appointments/{appointment}/status', [AppointmentStatusController::class, 'update'])->name('appointments.status.update');
    // Crm module: erasing a lead's contact at their request (P3-13), across all their leads.
    Route::post('/leads/{lead}/contact-erasure', [ContactErasureController::class, 'store'])->middleware('throttle:6,1')->name('leads.contact-erasure.store');

    // Crm module: the CSV exports of contacts and leads (P3-13), behind the crm.export plan feature.
    Route::get('/exports/{dataset}', [CrmExportController::class, 'show'])->whereIn('dataset', ['contacts', 'leads'])->name('exports.show');
    // The submissions of one form (S27), and a file sent with a lead's form.
    Route::get('/exports/forms/{section}', [FormExportController::class, 'show'])->whereUlid('section')->name('exports.forms.show');
    Route::get('/leads/{lead}/files/{file}', [LeadFileController::class, 'show'])->whereUuid('file')->name('leads.files.show');
    // A lead's priority and source (S24).
    Route::put('/leads/{lead}/details', [LeadDetailsController::class, 'update'])->name('leads.details.update');
    // A lead's follow-up (P3-05): set from a quick pick or a custom time, or cleared.
    Route::put('/leads/{lead}/follow-up', [LeadFollowUpController::class, 'update'])->name('leads.follow-up.update');
    Route::delete('/leads/{lead}/follow-up', [LeadFollowUpController::class, 'destroy'])->name('leads.follow-up.destroy');

    // The spam folder (P3-08): held submissions; update is "Not spam" (the lead is made and
    // announced), destroy deletes one. The block list of emails and IP hashes sits beside it.
    Route::get('/spam', [SpamController::class, 'index'])->name('spam.index');
    Route::patch('/spam/{submission}', [SpamController::class, 'update'])->name('spam.update');
    Route::delete('/spam/{submission}', [SpamController::class, 'destroy'])->name('spam.destroy');
    Route::resource('spam-blocks', SpamBlockController::class)->only(['store', 'destroy']);

    // Sites module: the onboarding wizard (P2-12), one step at a time; {step} is an OnboardingStep.
    // index resumes on the right step, destroy skips the wizard for the dashboard.
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::delete('/onboarding', [OnboardingController::class, 'destroy'])->name('onboarding.destroy');
    Route::get('/onboarding/{step}', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::put('/onboarding/{step}', [OnboardingController::class, 'update'])->name('onboarding.update');

    // Directory module: the website's place in the directory, chosen by its owner.
    Route::put('/websites/{website}/directory', [WebsiteDirectoryListingController::class, 'update'])->whereUlid('website')->name('websites.directory.update');
    Route::delete('/websites/{website}/directory', [WebsiteDirectoryListingController::class, 'destroy'])->whereUlid('website')->name('websites.directory.destroy');

    // Sites module: websites built from presets; the draft preview is for the owner only.
    // The shell's website switcher (P4-08) remembers the current website in the session.
    Route::put('/websites/current', [CurrentWebsiteController::class, 'update'])->name('websites.current.update');
    Route::resource('websites', WebsiteController::class)->except('edit');
    Route::get('/websites/{website}/preview', WebsitePreviewController::class)->name('websites.preview');
    Route::get('/websites/{website}/themes', [WebsiteThemeController::class, 'index'])->name('websites.themes');
    Route::put('/websites/{website}/theme', [WebsiteThemeController::class, 'update'])->name('websites.theme.update');

    // The style panel (P1-08): palette, fonts and corners for the current theme; destroy resets them.
    Route::get('/websites/{website}/style/edit', [WebsiteStyleController::class, 'edit'])->name('websites.style.edit');
    Route::put('/websites/{website}/style', [WebsiteStyleController::class, 'update'])->name('websites.style.update');
    Route::delete('/websites/{website}/style', [WebsiteStyleController::class, 'destroy'])->name('websites.style.destroy');

    // The header's main button (P1-45): the contact, service request or consultation form, or WhatsApp.
    Route::put('/websites/{website}/header-action', [WebsiteHeaderActionController::class, 'update'])->name('websites.header-action.update');

    // Appointment requests (P3-16): on or off per website, and whether it handles health information.
    Route::put('/websites/{website}/appointments', [WebsiteAppointmentsController::class, 'update'])->name('websites.appointments.update');

    // The website's languages (P2-09): Arabic only, English only, or both with a default; nothing is deleted.
    Route::put('/websites/{website}/languages', [WebsiteLanguageController::class, 'update'])->name('websites.languages.update');

    // The auto-reply to visitors who leave an email (P3-09): on or off, and its text per language.
    Route::put('/websites/{website}/auto-reply', [WebsiteAutoReplyController::class, 'update'])->name('websites.auto-reply.update');

    // Publishing (P1-09): store puts the draft online as a new version, destroy takes the website offline.
    Route::post('/websites/{website}/publication', [WebsitePublicationController::class, 'store'])->name('websites.publication.store');
    Route::delete('/websites/{website}/publication', [WebsitePublicationController::class, 'destroy'])->name('websites.publication.destroy');

    // The share kit's QR code (P2-13) as a PNG or SVG download, while the website is online.
    Route::get('/websites/{website}/qr-code', [WebsiteQrCodeController::class, 'show'])->name('websites.qr-code.show');

    // SEO settings (P1-24, P2-10): title, description and social image per language, indexing, favicon and Search Console.
    Route::get('/websites/{website}/seo/edit', [WebsiteSeoController::class, 'edit'])->name('websites.seo.edit');
    Route::put('/websites/{website}/seo', [WebsiteSeoController::class, 'update'])->name('websites.seo.update');

    // The website's image library, as JSON for the editor; {media} is an image uuid.
    // show gives the owner an image whose conversions are still queued (P2-03).
    Route::get('/websites/{website}/media', [WebsiteMediaController::class, 'index'])->name('websites.media.index');
    Route::post('/websites/{website}/media', [WebsiteMediaController::class, 'store'])->middleware('throttle:website-media')->name('websites.media.store');
    Route::get('/websites/{website}/media/{media}', [WebsiteMediaController::class, 'show'])->whereUuid('media')->name('websites.media.show');
    Route::delete('/websites/{website}/media/{media}', [WebsiteMediaController::class, 'destroy'])->whereUuid('media')->name('websites.media.destroy');

    // The section editor (P1-07). Scoped bindings: a section of another website is a 404.
    Route::scopeBindings()->group(function (): void {
        Route::get('/websites/{website}/sections', [WebsiteSectionController::class, 'index'])->name('websites.sections.index');
        Route::post('/websites/{website}/sections', [WebsiteSectionController::class, 'store'])->name('websites.sections.store');
        Route::put('/websites/{website}/sections/{section}', [WebsiteSectionController::class, 'update'])->name('websites.sections.update');
        Route::delete('/websites/{website}/sections/{section}', [WebsiteSectionController::class, 'destroy'])->name('websites.sections.destroy');
        Route::put('/websites/{website}/sections/{section}/position', [SectionPositionController::class, 'update'])->name('websites.sections.position');
        Route::post('/websites/{website}/sections/{section}/copy', [SectionCopyController::class, 'store'])->name('websites.sections.copy');

        // Editor v1 (P2-01): the selected section drawn from unsaved input, and undo of the last change.
        Route::post('/websites/{website}/sections/{section}/preview', [SectionPreviewController::class, 'store'])->name('websites.sections.preview');
        Route::post('/websites/{website}/undo', [SectionUndoController::class, 'store'])->name('websites.undo.store');
    });

    // Billing module (P4-03 â€“ P4-06): the plan, its usage and payments; the plans to compare and
    // check out; the free trial; cancelling; and, when the plan drops, the websites that stay published.
    Route::prefix('billing')->name('billing.')->group(function (): void {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:billing-checkout')->name('checkout.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/receipt', [PaymentReceiptController::class, 'show'])->name('payments.receipt');
        Route::post('/trial', [TrialController::class, 'store'])->name('trial.store');
        Route::delete('/subscription', [SubscriptionController::class, 'destroy'])->name('subscription.destroy');
        Route::get('/published-websites', [PublishedWebsitesController::class, 'edit'])->name('published-websites.edit');
        Route::put('/published-websites', [PublishedWebsitesController::class, 'update'])->name('published-websites.update');
        // The fake gateway's payment page, for local work and tests only (404 in production).
        Route::get('/fake-checkout/{payment}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
    });

    // Platform module: the feedback button of every dashboard page (P2-16), rate limited per user.
    Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:feedback')->name('feedback.store');

    Route::get('/settings/account', [AccountController::class, 'edit'])->withoutMiddleware(EnsureTermsAccepted::class)->name('settings.account');
    // Workspace module: deleting the workspace, and the account with its last workspace (P3-13), after a 14-day grace period.
    Route::post('/settings/workspace/deletion', [WorkspaceDeletionController::class, 'store'])->middleware('throttle:6,1')->name('settings.workspace.deletion.store');
    Route::delete('/settings/workspace/deletion', [WorkspaceDeletionController::class, 'destroy'])->name('settings.workspace.deletion.destroy');
    Route::get('/settings/storage', [StorageController::class, 'show'])->name('settings.storage');
    Route::get('/settings/data', [DataController::class, 'show'])->withoutMiddleware(EnsureTermsAccepted::class)->name('settings.data');
    // Workspace module: the export of the whole workspace (P3-13), built in the queue; the emailed link is signed and expires.
    Route::post('/settings/data/export', [WorkspaceExportController::class, 'store'])->middleware('throttle:workspace-exports')->name('settings.data.export.store');
    Route::get('/settings/data/export/{export}', [WorkspaceExportController::class, 'show'])->whereUlid('export')->middleware('signed')->withoutMiddleware(EnsureTermsAccepted::class)->name('settings.data.export.show');

    // Notifications module (P1-16 – P1-18, P3-10): which alerts go to which channel, the delivery
    // log with "send again", and the Telegram connection. "store" makes a one-time t.me link;
    // "show" answers the page's status polling.
    Route::get('/settings/notifications', [NotificationSettingsController::class, 'edit'])->name('settings.notifications');
    Route::put('/settings/notifications', [NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
    Route::get('/settings/notifications/deliveries', [NotificationDeliveryController::class, 'index'])->name('settings.notifications.deliveries');
    Route::post('/settings/notifications/deliveries/{delivery}/retry', [NotificationDeliveryRetryController::class, 'store'])->name('settings.notifications.deliveries.retry');
    Route::get('/settings/notifications/telegram', [TelegramConnectionController::class, 'show'])->name('settings.notifications.telegram.show');
    Route::post('/settings/notifications/telegram', [TelegramConnectionController::class, 'store'])
        ->middleware('throttle:telegram-link')
        ->name('settings.notifications.telegram.store');
    Route::patch('/settings/notifications/telegram/{channel}', [TelegramChannelController::class, 'update'])->name('settings.notifications.telegram.update');
    Route::delete('/settings/notifications/telegram/{channel}', [TelegramChannelController::class, 'destroy'])->name('settings.notifications.telegram.destroy');
    Route::post('/settings/notifications/telegram/{channel}/test', [TelegramTestMessageController::class, 'store'])
        ->middleware('throttle:telegram-test')
        ->name('settings.notifications.telegram.test');

    // Asks for the password first, so the two-step actions it posts to are confirmed.
    Route::get('/settings/security', [SecurityController::class, 'edit'])
        ->middleware('password.confirm')
        ->name('settings.security');
});

/*
 * Admin area for Tawasol staff (EnsureAdminAccess: staff + two-step verification,
 * 404 for everyone else). Asks for the password again every few hours.
 */
Route::middleware(['auth', 'admin', 'password.confirm'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/workspaces', [AdminWorkspaceController::class, 'index'])->name('workspaces.index');

    // Directory module: taking a website out of the directory and letting it back in.
    Route::get('/directory', [AdminDirectoryListingController::class, 'index'])->name('directory.index');
    Route::put('/directory/{listing}', [AdminDirectoryListingController::class, 'update'])->whereUlid('listing')->name('directory.update');
    Route::delete('/directory/{listing}', [AdminDirectoryListingController::class, 'destroy'])->whereUlid('listing')->name('directory.destroy');

    // Platform module: websites across workspaces, their suspension (P1-20) and the abuse report queue (P1-21).
    Route::get('/websites', [AdminWebsiteController::class, 'index'])->name('websites.index');
    Route::get('/websites/{website}', [AdminWebsiteController::class, 'show'])->whereUlid('website')->name('websites.show');
    Route::post('/websites/{website}/suspension', [AdminWebsiteSuspensionController::class, 'store'])->whereUlid('website')->name('websites.suspension.store');
    Route::delete('/websites/{website}/suspension', [AdminWebsiteSuspensionController::class, 'destroy'])->whereUlid('website')->name('websites.suspension.destroy');
    Route::get('/abuse-reports', [AdminAbuseReportController::class, 'index'])->name('abuse-reports.index');
    Route::patch('/abuse-reports/{abuseReport}', [AdminAbuseReportController::class, 'update'])->name('abuse-reports.update');

    // Platform module: the private beta (P2-16): invite codes, the waitlist and its approvals, and owners' feedback.
    Route::resource('invites', AdminBetaInviteController::class)->except('show');
    Route::get('/waitlist', [AdminWaitlistController::class, 'index'])->name('waitlist.index');
    Route::post('/waitlist/{waitlistEntry}/invitation', [AdminWaitlistInvitationController::class, 'store'])->whereUlid('waitlistEntry')->name('waitlist.invitation.store');
    Route::get('/feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');

    // Billing module (P4-07): pending manual payments, a workspace's subscription and payments, and
    // granting a plan, starting a trial or confirming a payment, each with an audited reason.
    Route::get('/billing', [AdminBillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/workspaces/{workspace}', [AdminWorkspaceBillingController::class, 'show'])->whereUlid('workspace')->name('billing.workspaces.show');
    Route::post('/billing/workspaces/{workspace}/grant', [AdminPlanGrantController::class, 'store'])->whereUlid('workspace')->name('billing.workspaces.grant.store');
    Route::post('/billing/workspaces/{workspace}/trial', [AdminTrialController::class, 'store'])->whereUlid('workspace')->name('billing.workspaces.trial.store');
    Route::post('/billing/payments/{payment}/confirmation', [AdminPaymentConfirmationController::class, 'store'])->whereUlid('payment')->name('billing.payments.confirmation.store');
});

<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\Forms\FormField;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\ReadyForm;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Services\FormSchemas;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;

it('offers the Freelancer preset on the Minimal theme with the five sections', function (): void {
    $preset = app(PresetRegistry::class)->find('freelancer');

    expect(array_keys(app(PresetRegistry::class)->all()))->toBe(['freelancer', 'consultant', 'portfolio', 'cv', 'tech', 'doctor', 'lawyer', 'accountant', 'designer', 'photographer', 'video_editor', 'blank'])
        ->and($preset?->template)->toBe('minimal')
        ->and($preset?->sections)->toBe(['hero', 'about', 'services', 'contact', 'social'])
        ->and($preset?->name(Locale::Arabic))->toBe('موقع فريلانسر')
        ->and($preset?->name(Locale::English))->toBe('Freelancer website');
});

it('gives every preset section valid demo copy in each language, over the type defaults', function (Locale $locale, string $contactTitle): void {
    $sections = app(SectionRegistry::class);

    foreach (app(PresetRegistry::class)->all() as $preset) {
        foreach ($preset->sections as $key) {
            $type = $sections->find($key);
            $content = $preset->content($type, $locale);

            expect(Validator::make($content, $type->rules())->passes())->toBeTrue("{$preset->key}.{$key} demo copy is invalid")
                ->and(View::exists("sites.themes.{$preset->template}.sections.{$key}.{$preset->variant($type)}") || View::exists("sites.sections.{$key}.{$preset->variant($type)}"))->toBeTrue();
        }
    }

    $contact = app(PresetRegistry::class)->find('freelancer')?->content($sections->find('contact'), $locale);

    expect($contact['title'])->toBe($contactTitle)
        ->and($contact['show_email'])->toBeTrue();
})->with([
    'Arabic' => [Locale::Arabic, 'عندك مشروع؟'],
    'English' => [Locale::English, 'Have a project in mind?'],
]);

it('offers the Tech preset on the Tech theme with its twelve sections', function (): void {
    $preset = app(PresetRegistry::class)->find('tech');
    $sections = app(SectionRegistry::class);

    expect($preset?->template)->toBe('tech')
        ->and($preset?->sections)->toBe(['hero', 'features', 'about', 'services', 'stats', 'portfolio', 'testimonials', 'logos', 'faq', 'cta', 'contact', 'social'])
        ->and($preset?->variant($sections->find('hero')))->toBe('split')
        ->and($preset?->settingsFor($sections->find('about')))->toBe(['tone' => 'alt'])
        ->and($preset?->settingsFor($sections->find('hero')))->toBeNull()
        ->and($preset?->name(Locale::Arabic))->toBe('خدمات تقنية وبرمجيات')
        ->and($preset?->name(Locale::English))->toBe('IT services and software');
});

it('starts a preset section in the first layout of its type unless the preset picks another', function (): void {
    $sections = app(SectionRegistry::class);
    $preset = new Preset('consultant', 'minimal', ['hero', 'about'], variants: ['hero' => 'cover']);

    expect($preset->variant($sections->find('hero')))->toBe('cover')
        ->and($preset->variant($sections->find('about')))->toBe($sections->find('about')?->variants()[0]);
});

it('refuses a preset with an unknown section type or a taken key', function (Preset $preset, string $message): void {
    $registry = new PresetRegistry(app(SectionRegistry::class));
    $registry->register(new Preset('consultant', 'minimal', ['hero']));

    expect(fn () => $registry->register($preset))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'unknown section' => [new Preset('portfolio', 'minimal', ['hero', 'guestbook']), 'unknown section type [guestbook]'],
    'taken key' => [new Preset('consultant', 'minimal', ['about']), 'already registered'],
    'unknown layout' => [new Preset('portfolio', 'minimal', ['hero'], variants: ['hero' => 'slider']), 'unknown layout [slider]'],
    'layout for a missing section' => [new Preset('portfolio', 'minimal', ['hero'], variants: ['about' => 'text']), 'unknown layout [text]'],
    'unknown tone' => [new Preset('portfolio', 'minimal', ['hero'], settings: ['hero' => ['tone' => 'neon']]), 'settings it cannot have'],
    'unknown setting' => [new Preset('portfolio', 'minimal', ['hero'], settings: ['hero' => ['width' => 'full']]), 'settings it cannot have'],
    'settings for a missing section' => [new Preset('portfolio', 'minimal', ['hero'], settings: ['about' => ['tone' => 'alt']]), 'settings it cannot have'],
    'ready-made questions without a request form' => [new Preset('portfolio', 'minimal', ['hero'], readyForm: ReadyForm::Logo), 'without a service request section'],
    'appointment section without appointments' => [new Preset('portfolio', 'minimal', ['hero', 'appointment']), 'without turning appointment requests on'],
    'appointment button with appointments off' => [new Preset('portfolio', 'minimal', ['hero'], appointments: new AppointmentSettings(enabled: false), headerAction: HeaderAction::BookAppointment), 'without turning appointment requests on'],
]);

it('creates each new preset\'s sections in order, with its demo copy in Arabic and English', function (string $key, string $theme, array $sections, string $arabicTitle, string $englishTitle): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($workspace->owner);

    $this->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => $key])->assertRedirect();

    [$website, $stored] = app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): array => [
        Website::query()->sole(),
        PageSection::query()->orderBy('sort_order')->get(),
    ]);
    $preset = app(PresetRegistry::class)->find($key);
    $types = app(SectionRegistry::class);
    $contact = $stored->firstWhere('type', 'contact');

    expect($website->preset_key)->toBe($key)
        ->and($website->template_key)->toBe($theme)
        ->and($website->locales)->toBe(['ar', 'en'])
        ->and($stored->pluck('type')->all())->toBe($sections)
        ->and($stored->pluck('sort_order')->all())->toBe(range(10, count($sections) * 10, 10))
        ->and($stored->map(fn (PageSection $section): string => $section->variant)->all())
        ->toBe(array_map(fn (string $type): string => $preset->variant($types->find($type)), $sections))
        ->and($contact->contentFor('ar')['title'])->toBe($arabicTitle)
        ->and($contact->contentFor('en')['title'])->toBe($englishTitle);
})->with([
    'Consultant' => ['consultant', 'minimal', ['hero', 'about', 'services', 'process', 'testimonials', 'faq', 'consultation', 'contact'], 'تواصل معي', 'Get in touch'],
    'Portfolio' => ['portfolio', 'modern', ['hero', 'portfolio', 'about', 'testimonials', 'contact'], 'هل لديك مشروع؟', 'Have a project in mind?'],
    'CV' => ['cv', 'vcard', ['hero', 'about', 'experience', 'education', 'skills', 'projects', 'certifications', 'contact'], 'تواصل معي', 'Get in touch'],
    'Designer' => ['designer', 'modern', ['hero', 'portfolio', 'services', 'projects', 'process', 'service_request', 'contact', 'social'], 'لديك سؤال؟', 'Have a question?'],
    'Photographer' => ['photographer', 'minimal', ['hero', 'gallery', 'portfolio', 'services', 'service_request', 'faq', 'contact', 'social'], 'تواصل معي', 'Get in touch'],
    'Video editor' => ['video_editor', 'tech', ['hero', 'portfolio', 'services', 'process', 'service_request', 'faq', 'contact', 'social'], 'لديك سؤال؟', 'Have a question?'],
    'Blank' => ['blank', 'minimal', ['hero', 'contact'], 'تواصل معي', 'Get in touch'],
    'Doctor' => ['doctor', 'minimal', ['hero', 'about', 'services', 'appointment', 'locations', 'faq', 'contact', 'social'], 'تواصل مع العيادة', 'Contact the clinic'],
    'Lawyer' => ['lawyer', 'executive', ['hero', 'about', 'services', 'process', 'faq', 'appointment', 'locations', 'contact', 'social'], 'تواصل مع المكتب', 'Contact the office'],
    'Accountant' => ['accountant', 'executive', ['hero', 'about', 'services', 'features', 'process', 'faq', 'appointment', 'locations', 'contact', 'social'], 'تواصل معنا', 'Contact us'],
]);

it('starts the professional presets with appointment requests on, the Book appointment button and no testimonials or prices', function (string $key, bool $sensitive, string $englishTitle, string $arabicTitle): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($workspace->owner);

    $this->post(route('websites.store'), ['name' => 'Office', 'languages' => 'ar_en', 'preset' => $key])->assertRedirect();

    [$website, $sections] = app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): array => [
        Website::query()->sole(),
        PageSection::query()->orderBy('sort_order')->get()->keyBy('type'),
    ]);

    expect(AppointmentSettings::fromSettings($website->settings))->toEqual(new AppointmentSettings(enabled: true, sensitive: $sensitive))
        ->and(HeaderAction::fromSettings($website->settings))->toBe(HeaderAction::BookAppointment)
        ->and($sections->keys()->all())->not->toContain('testimonials', 'pricing', 'stats')
        ->and($sections['services']->contentFor('en')['show_prices'])->toBeFalse()
        ->and($sections['services']->contentFor('ar')['show_prices'])->toBeFalse()
        ->and($sections['appointment']->contentFor('en')['title'])->toBe($englishTitle)
        ->and($sections['appointment']->contentFor('ar')['title'])->toBe($arabicTitle)
        ->and($sections['appointment']->settings)->toEqual(['in_menu' => true])
        ->and($sections['hero']->contentFor('en')['secondary_url'])->toBe('#appointment');
})->with([
    'Doctor' => ['doctor', true, 'Book an appointment', 'احجز موعدك'],
    'Lawyer' => ['lawyer', false, 'Book a consultation', 'احجز استشارة'],
    'Accountant' => ['accountant', false, 'Book a meeting', 'احجز اجتماعًا'],
]);

it('keeps medical details out of a Doctor website\'s appointment form', function (): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'en']);
    $this->actingAs($workspace->owner);

    $this->post(route('websites.store'), ['name' => 'Nour Clinic', 'languages' => 'en_ar', 'preset' => 'doctor']);

    [$section, $schema] = app(CurrentWorkspace::class)->runAs($workspace->toContext(), function (): array {
        $section = PageSection::query()->where('type', AppointmentSection::KEY)->sole();

        return [$section, app(FormSchemas::class)->forSection($section, [Locale::English, Locale::Arabic])];
    });

    expect($schema?->questions)->toBe([])
        ->and(array_map(fn (FormField $field): string => $field->key, $schema->fields ?? []))->toBe(['preferred_day', 'time_preference', VisitorField::PREFERRED_TIME, 'name', 'phone', 'email', 'notes'])
        ->and($section->contentFor('en')['notes_hint'])->toBe('Please do not include symptoms or other medical details. The doctor will ask about them at your visit.')
        ->and($section->contentFor('ar')['notes_hint'])->toBe('يُرجى عدم ذكر الأعراض أو أي تفاصيل طبية، وسيسألك الطبيب عنها أثناء الزيارة.');
});

it('creates a professional website with appointment requests off when the plan leaves them out', function (): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($workspace->owner);
    config(['plans.plans.free.features' => [...config('plans.plans.free.features'), 'appointments.requests' => false]]);

    $this->post(route('websites.store'), ['name' => 'Nour Clinic', 'languages' => 'ar', 'preset' => 'doctor'])->assertRedirect();

    $website = app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): Website => Website::query()->sole());

    expect(AppointmentSettings::fromSettings($website->settings))->toEqual(new AppointmentSettings(enabled: false, sensitive: true))
        ->and(HeaderAction::fromSettings($website->settings))->toBe(HeaderAction::Contact);
});

it('offers the professional presets in the onboarding wizard', function (): void {
    $this->actingAs(Workspace::factory()->create(['default_locale' => 'ar'])->owner);

    $this->get(route('onboarding.index'));
    $this->put(route('onboarding.update', OnboardingStep::Language), ['languages' => 'ar_en']);

    $response = $this->get(route('onboarding.show', 'preset'))->assertOk();

    foreach (['doctor', 'lawyer', 'accountant'] as $key) {
        $response->assertSee('value="'.$key.'"', false)
            ->assertSeeText(app(PresetRegistry::class)->find($key)?->name());
    }
});

it('gives the new presets demo copy of their own in each language', function (): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'en']);
    $this->actingAs($workspace->owner);

    $this->post(route('websites.store'), ['name' => 'Advice Co', 'languages' => 'en_ar', 'preset' => 'consultant']);

    $sections = app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn () => PageSection::query()->orderBy('sort_order')->get()->keyBy('type'));
    $process = $sections['process'];

    expect(array_column($process->contentFor('en')['items'], 'title'))->toBe(['A first conversation', 'Analysis', 'A clear plan', 'Follow-up'])
        ->and(array_column($process->contentFor('ar')['items'], 'title'))->toBe(['محادثة تعريفية', 'التحليل', 'خطة واضحة', 'المتابعة'])
        ->and(array_column($process->contentFor('ar')['items'], 'icon'))->toBe(['chat', 'search', 'light-bulb', 'chart'])
        ->and($sections['hero']->contentFor('en')['secondary_url'])->toBe('#consultation')
        ->and($sections['consultation']->settings)->toEqual(['in_menu' => true])
        ->and($sections['process']->settings)->toEqual(['tone' => 'alt']);
});

it('shows every preset as a card with its description on the create screen', function (): void {
    $this->actingAs(Workspace::factory()->create()->owner);

    $response = $this->get(route('websites.create'))->assertOk();

    foreach (app(PresetRegistry::class)->all() as $preset) {
        $response->assertSee('value="'.$preset->key.'"', false)
            ->assertSeeText($preset->name())
            ->assertSeeText($preset->description());
    }
});

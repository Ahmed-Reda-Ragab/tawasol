{{--
    The form of every form section, in every theme (plan §6.2 and Part B §9, P1-39). It draws a
    FormSchema in the page language: real labels, autocomplete and inputmode, phone and email
    left-to-right, the owner's text with dir="auto", a mark on required inputs, and errors under
    each input. Styled with the theme tokens, so it fits every theme and every tone.

    <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" />
    <x-sites.form … :styles="['label' => '…', 'field' => '…', 'button' => '…', 'note' => '…']" />  a theme's own look
    <x-sites.form … layout="inline" />    inputs side by side, choices as menus (the call-back band)
    <x-sites.form … :steps="$steps" />    in steps with Alpine; one long form without JavaScript

    Props:
    - schema: the FormSchema the section view receives as $form.
    - site: the SiteContext (page language, draft preview).
    - section-id: posted as section_id, so the endpoint finds this form's schema in the published snapshot.
    - styles: classes for label, field, button, note, choice (a radio or the consent box) and secondary (Back).
    - steps: list of ['title' => …, 'fields' => [keys]]. Custom questions get a step of their own and the
      consent box ends the last step. With fewer than two steps the form is drawn in one piece.
    - action: where it posts. By default route('site.forms.store') once that route exists (P1-11); until
      then, and in the draft preview, the button is disabled.
    - honeypot: the name of a honeypot input for the endpoint to check (P1-11); null prints none.
    - token: a signed form token, posted as form_token (P1-11); null prints none.

    Posts section_id and locale besides the answers. After a submit without JavaScript the endpoint
    redirects back with the errors and old input (old('section_id') names this section, so another
    form on the page keeps its own state), or with session('site_form') = ['section' => id,
    'whatsapp' => url|null], which shows the thank-you message (and the WhatsApp button) instead of the form.

    A service is chosen in advance by ?service={id} on the page, or by a click on any element with
    data-request-service="{id}" (resources/js/site/form.js).
--}}
@props([
    'schema',
    'site',
    'sectionId' => null,
    'styles' => [],
    'layout' => 'stacked',
    'steps' => [],
    'action' => null,
    'honeypot' => null,
    'token' => null,
])

@php
    $locale = $site->locale;
    $language = $locale->value;
    $formId = 'form-'.(filled($sectionId) ? $sectionId : $schema->formType);
    $inline = $layout === 'inline';
    $styles = [
        'label' => 'text-sm font-medium',
        'field' => 'block w-full rounded-site border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-primary focus:ring-4 focus:ring-primary/15',
        'button' => 'rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary',
        'secondary' => 'rounded-site border border-current px-6 py-3 text-sm font-semibold',
        'note' => 'text-sm text-muted',
        'choice' => 'flex cursor-pointer items-center gap-2 rounded-site border border-line bg-page px-3 py-2 text-sm text-ink transition has-checked:border-primary has-checked:ring-2 has-checked:ring-primary/20 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary/40',
        ...$styles,
    ];

    if ($action === null && \Illuminate\Support\Facades\Route::has('site.forms.store')) {
        try {
            $action = route('site.forms.store');
        } catch (\Illuminate\Routing\Exceptions\UrlGenerationException) {
            $action = null;
        }
    }

    $closed = $site->preview || $action === null;
    $ownSubmit = filled($sectionId) && old(\App\Modules\Sites\DTOs\Forms\FormSchema::SECTION_INPUT) === $sectionId;
    $errorBag = session('errors');
    $messages = $ownSubmit && $errorBag instanceof \Illuminate\Support\ViewErrorBag ? $errorBag->getBag('default') : new \Illuminate\Support\MessageBag;
    $sent = session(\App\Modules\Sites\DTOs\Forms\FormSchema::FLASH);
    $sent = filled($sectionId) && is_array($sent) && ($sent['section'] ?? null) === $sectionId ? $sent : null;
    $whatsApp = is_string($sent['whatsapp'] ?? null) && str_starts_with($sent['whatsapp'], 'https://wa.me/') ? $sent['whatsapp'] : null;

    $consent = $schema->input(\App\Modules\Sites\DTOs\Forms\VisitorField::CONSENT);
    $standard = array_values(array_filter($schema->fields, static fn ($field): bool => $field->key !== \App\Modules\Sites\DTOs\Forms\VisitorField::CONSENT));

    $requested = request()->query('service');
    $service = $schema->input(\App\Modules\Sites\DTOs\Forms\VisitorField::SERVICE);
    $preselected = is_string($requested) && $service?->option($requested) !== null ? $requested : null;

    $valueOf = static function ($field) use ($ownSubmit, $preselected): mixed {
        if ($ownSubmit) {
            return old($field->key);
        }

        return $field->key === \App\Modules\Sites\DTOs\Forms\VisitorField::SERVICE ? $preselected : null;
    };

    $groups = [];

    if ($steps !== []) {
        $placed = [];

        foreach ($steps as $step) {
            $stepFields = [];

            foreach ($step['fields'] ?? [] as $key) {
                $field = $schema->input((string) $key);

                if ($field !== null && ! $field->isQuestion() && $field->key !== \App\Modules\Sites\DTOs\Forms\VisitorField::CONSENT && ! isset($placed[$field->key])) {
                    $stepFields[] = $field;
                    $placed[$field->key] = true;
                }
            }

            if ($stepFields !== []) {
                $groups[] = ['title' => (string) ($step['title'] ?? ''), 'fields' => $stepFields];
            }
        }

        $unplaced = array_values(array_filter($standard, static fn ($field): bool => ! isset($placed[$field->key])));

        if ($unplaced !== [] && $groups !== []) {
            $groups[array_key_last($groups)]['fields'] = [...$groups[array_key_last($groups)]['fields'], ...$unplaced];
        }

        if ($schema->questions !== []) {
            $groups[] = ['title' => __('forms.steps.questions', [], $language), 'fields' => $schema->questions];
        }

        if ($consent !== null && $groups !== []) {
            $groups[array_key_last($groups)]['fields'][] = $consent;
        }

        if (count($groups) < 2) {
            $groups = [];
        }
    }

    $inputs = [...$standard, ...$schema->questions, ...($consent !== null ? [$consent] : [])];
    $hasRequired = collect($inputs)->contains(fn ($field): bool => $field->required);
    $config = [
        'steps' => count($groups),
        'titles' => array_column($groups, 'title'),
        'progress' => __('forms.steps.progress', [], $language),
    ];
    $grid = $inline ? 'flex flex-wrap items-start gap-4' : 'grid gap-5 sm:grid-cols-2';
@endphp

<div {{ $attributes->class('flex flex-col gap-5') }} data-site-form="{{ $schema->formType }}">
    @if ($sent !== null)
        <div role="status" class="flex flex-col items-start gap-4 rounded-site border border-line bg-surface p-6 text-ink">
            <p class="text-lg font-semibold" dir="auto">{{ $schema->successMessage($locale) }}</p>
            @if ($whatsApp !== null)
                <a href="{{ $whatsApp }}" target="_blank" rel="noopener noreferrer" class="{{ $styles['button'] }}">{{ __('forms.whatsapp.continue', [], $language) }}</a>
            @endif
        </div>
    @else
        <form
            id="{{ $formId }}"
            method="POST"
            action="{{ $action ?? '#' }}"
            class="relative flex flex-col gap-5"
            x-data="siteForm(@js($config))"
            x-on:site-request-service.window="onRequestService($event)"
            @if ($closed) x-on:submit.prevent @endif
            data-form-type="{{ $schema->formType }}"
            @if ($groups !== []) data-form-steps="{{ count($groups) }}" @endif
        >
            <input type="hidden" name="{{ \App\Modules\Sites\DTOs\Forms\FormSchema::SECTION_INPUT }}" value="{{ $sectionId }}">
            <input type="hidden" name="{{ \App\Modules\Sites\DTOs\Forms\FormSchema::LOCALE_INPUT }}" value="{{ $language }}">
            @if ($token !== null)
                <input type="hidden" name="{{ \App\Modules\Sites\DTOs\Forms\FormSchema::TOKEN_INPUT }}" value="{{ $token }}">
            @endif
            @if ($honeypot !== null)
                <div aria-hidden="true" class="pointer-events-none absolute -z-10 size-px overflow-hidden opacity-0">
                    <input type="text" name="{{ $honeypot }}" tabindex="-1" autocomplete="off">
                </div>
            @endif

            @if ($hasRequired && ! $inline)
                <p class="{{ $styles['note'] }}">{{ __('forms.required_note', [], $language) }}</p>
            @endif

            @if ($groups === [])
                <div class="{{ $grid }}">
                    @foreach ($inputs as $field)
                        <x-sites.form-field :field="$field" :locale="$locale" :form-id="$formId" :value="$valueOf($field)" :error="$messages->first($field->key)" :styles="$styles" :inline="$inline" />
                    @endforeach
                </div>
            @else
                <p class="sr-only" aria-live="polite" x-text="announcement"></p>
                <div x-cloak x-show="enhanced" class="flex flex-col gap-2" aria-hidden="true">
                    <p class="{{ $styles['note'] }}" x-text="progress()"></p>
                    <div class="flex gap-1.5">
                        @foreach ($groups as $index => $group)
                            <span class="h-1.5 flex-1 rounded-full transition-colors" x-bind:class="step >= {{ $index }} ? 'bg-primary' : 'bg-line'"></span>
                        @endforeach
                    </div>
                </div>

                @foreach ($groups as $index => $group)
                    <fieldset data-form-step="{{ $index }}" x-show="isStep({{ $index }})" class="flex min-w-0 flex-col">
                        <legend class="mb-4 font-heading text-lg font-semibold" dir="auto">{{ $group['title'] }}</legend>
                        <div class="{{ $grid }}">
                            @foreach ($group['fields'] as $field)
                                <x-sites.form-field :field="$field" :locale="$locale" :form-id="$formId" :value="$valueOf($field)" :error="$messages->first($field->key)" :styles="$styles" :inline="$inline" />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            @endif

            <div @class(['flex flex-wrap items-center gap-4', 'w-full' => ! $inline])>
                @if ($groups !== [])
                    <button type="button" x-cloak x-show="enhanced && step > 0" x-on:click="back()" class="{{ $styles['secondary'] }}">{{ __('forms.steps.back', [], $language) }}</button>
                    <button type="button" x-cloak x-show="enhanced && ! isLast()" x-on:click="next()" class="{{ $styles['button'] }}">{{ __('forms.steps.next', [], $language) }}</button>
                @endif
                <button type="submit" @disabled($closed) @if ($groups !== []) x-show="isLast()" @endif class="{{ $styles['button'] }} disabled:cursor-not-allowed disabled:opacity-60">
                    <span dir="auto">{{ $schema->submitLabel($locale) }}</span>
                </button>
                @if ($site->preview)
                    <p class="{{ $styles['note'] }}">{{ __('site.contact.preview_note', [], $language) }}</p>
                @endif
            </div>
        </form>
    @endif
</div>

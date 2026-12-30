{{--
    Shared · Contact, split (P1-40): the form beside the owner's details, styled with the theme
    tokens only. The details are the email and phone the owner shows, the location from the
    profile, and a WhatsApp link when the phone is shown in international form.

    $form (FormSchema) comes from SectionRenderer; $details from ContactSection::viewData().
--}}
@php
    $language = $site->locale->value;
    $hasDetails = array_filter($details) !== [];
    $badge = 'flex size-11 shrink-0 items-center justify-center rounded-full bg-surface text-primary-ink ring-1 ring-line';
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="@container mx-auto max-w-6xl">
        <div class="grid gap-10 @3xl:grid-cols-[2fr_3fr] @3xl:gap-14">
            <div class="flex min-w-0 flex-col gap-8">
                <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

                @if ($hasDetails)
                    <ul class="flex flex-col gap-5">
                        @if ($details['email'] !== null)
                            <li>
                                <a href="mailto:{{ $details['email'] }}" class="group flex items-center gap-4">
                                    <span class="{{ $badge }}">
                                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                                    </span>
                                    <span class="flex min-w-0 flex-col">
                                        <span class="text-sm text-muted">{{ __('site.contact.email', [], $language) }}</span>
                                        <span dir="ltr" class="font-semibold break-all group-hover:underline">{{ $details['email'] }}</span>
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if ($details['phone'] !== null)
                            <li>
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $details['phone']) }}" class="group flex items-center gap-4">
                                    <span class="{{ $badge }}">
                                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                                    </span>
                                    <span class="flex min-w-0 flex-col">
                                        <span class="text-sm text-muted">{{ __('site.contact.phone', [], $language) }}</span>
                                        <bdi dir="ltr" class="font-semibold group-hover:underline">{{ $details['phone'] }}</bdi>
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if ($details['location'] !== null)
                            <li class="flex items-center gap-4">
                                <span class="{{ $badge }}">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                </span>
                                <span class="flex min-w-0 flex-col">
                                    <span class="text-sm text-muted">{{ __('site.contact.location', [], $language) }}</span>
                                    <span dir="auto" class="font-semibold">{{ $details['location'] }}</span>
                                </span>
                            </li>
                        @endif
                    </ul>

                    @if ($details['whatsapp'] !== null)
                        <div>
                            <a href="{{ $details['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-site border border-line bg-surface px-5 py-3 text-sm font-semibold text-ink transition hover:border-primary">
                                <svg class="size-5 text-primary" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
                                {{ __('site.contact.whatsapp', [], $language) }}
                                <span class="sr-only">{{ __('site.new_tab', [], $language) }}</span>
                            </a>
                        </div>
                    @endif
                @endif
            </div>

            <div class="min-w-0 rounded-site border border-line bg-surface p-6 sm:p-8">
                <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" />
            </div>
        </div>
    </div>
</x-sites.section>

{{--
    The preview's note on a Book Appointment section while the website's appointments are off
    (P3-16): visitors do not see the section until the owner turns them on. Prints nothing
    while they are on.
--}}
@unless ($appointmentsOn)
    <p class="rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.appointments_off', [], $site->locale->value) }}</p>
@endunless

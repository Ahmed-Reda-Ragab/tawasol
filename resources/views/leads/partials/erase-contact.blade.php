{{--
    Erasing the lead's contact at their request (P3-13): their name, email, phone and answers
    go from all their leads, with the member's password; the leads stay for the counts. Once
    erased, the date it happened. Crm\Http\Controllers\ContactErasureController. Included by leads.show.
--}}
<x-ui.card :title="__('data.erasure.title')" id="contact-erasure">
    @if ($contact->isErased())
        <p class="text-sm text-stone-600" data-lead="erased">{{ __('data.erasure.erased', ['date' => $format->date($contact->erased_at)]) }}</p>
    @else
        <form method="POST" action="{{ route('leads.contact-erasure.store', $lead) }}" class="flex flex-col gap-4">
            @csrf
            <p class="text-sm text-stone-600">{{ __('data.erasure.description') }}</p>
            <x-ui.input name="password" id="contact-erasure-password" type="password" bag="contactErasure" :label="__('data.erasure.password')" required autocomplete="current-password" />
            <div>
                <x-ui.button type="submit" variant="danger" size="sm" icon="trash">{{ __('data.erasure.action') }}</x-ui.button>
            </div>
        </form>
    @endif
</x-ui.card>

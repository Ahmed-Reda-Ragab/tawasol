{{--
    How the visitor is told about a time the owner sets (P3-16): email, WhatsApp or not at all,
    as radios. A way the visitor cannot be reached is disabled and says why. $form (an id prefix),
    $choices, $canEmail, $canWhatsapp, $bag (the error bag).
--}}
@php
    $chosen = old('notify', $canEmail ? 'email' : ($canWhatsapp ? 'whatsapp' : 'none'));
    $error = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->first('notify');
@endphp

<fieldset class="flex flex-col gap-2" @if ($error) aria-describedby="{{ $form }}-notify-error" @endif>
    <legend class="mb-1 text-sm font-medium text-stone-700">{{ __('appointments.fields.notify') }}</legend>
    @foreach ($choices as $choice)
        @php
            $disabled = ($choice === 'email' && ! $canEmail) || ($choice === 'whatsapp' && ! $canWhatsapp);
        @endphp
        <label @class(['flex items-start gap-3 text-sm', 'text-stone-400' => $disabled, 'text-stone-800' => ! $disabled])>
            <input type="radio" name="notify" value="{{ $choice }}" @checked($chosen === $choice && ! $disabled) @disabled($disabled) required class="mt-0.5 size-4 shrink-0 accent-brand-600">
            <span>
                {{ __('appointments.notify.'.$choice) }}
                @if ($disabled)
                    <span class="block text-xs">{{ __('appointments.notify.no_'.$choice) }}</span>
                @endif
            </span>
        </label>
    @endforeach
    @if ($error)
        <p id="{{ $form }}-notify-error" class="text-sm text-red-600">{{ $error }}</p>
    @endif
</fieldset>

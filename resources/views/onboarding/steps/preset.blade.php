{{--
    Step 2: the profession, as one of the presets.
    $presets (array<string, Preset>), $chosen (a preset key or null).
--}}
@include('websites.partials.preset-cards', ['presets' => $presets, 'chosen' => old('preset', $chosen)])

{{--
    A small generic sketch of a section layout, made of boxes, for the add-section picker.
    $variant: the variant key. Common names get a recognisable shape (a timeline, chips and
    level bars for the profile sections too); any other gets a generic block. Drawn left-to-right and mirrored in RTL, like the pages themselves.
    $typeKey (optional): the section type, for a layout a type draws its own way (the contact
    form's "split" is a form beside details, the call-back "band" a band with a short form).
--}}
@php
    $shape = match ($variant) {
        'centered', 'cover' => $variant,
        'split', 'image' => 'split',
        'text' => 'text',
        'cards' => 'cards',
        'icons' => 'icons',
        'list' => 'list',
        'grid' => 'grid',
        'form' => 'form',
        'footer' => 'footer',
        'accordion', 'columns', 'band', 'boxed' => $variant,
        'masonry', 'carousel', 'row' => $variant,
        'card' => 'form-card',
        'steps' => 'form-steps',
        'floating' => 'floating',
        'timeline', 'chips', 'bars' => $variant,
        'table' => 'table',
        'prose' => 'prose',
        'two_columns' => 'two-columns',
        'fade' => 'slider-fade',
        'slide' => 'slider-slide',
        default => 'generic',
    };
    $shape = [
        'contact.split' => 'form-split',
        'callback.band' => 'form-band',
        'whatsapp.band' => 'chat-band',
        'pricing.cards' => 'pricing-cards',
        'process.steps' => 'process-steps',
        'team.grid' => 'team-grid',
        'team.list' => 'team-list',
    ][($typeKey ?? '').'.'.$variant] ?? $shape;
@endphp

<svg viewBox="0 0 120 72" class="aspect-[5/3] w-full rounded-md bg-stone-50 ring-1 ring-stone-200 ring-inset rtl:-scale-x-100" aria-hidden="true" focusable="false">
    @switch($shape)
        @case('centered')
            <rect x="38" y="16" width="44" height="7" rx="2" class="fill-stone-400" />
            <rect x="28" y="28" width="64" height="4" rx="2" class="fill-stone-300" />
            <rect x="34" y="35" width="52" height="4" rx="2" class="fill-stone-300" />
            <rect x="46" y="47" width="28" height="9" rx="3" class="fill-brand-400" />
            @break

        @case('cover')
            <rect x="6" y="6" width="108" height="60" rx="4" class="fill-stone-300" />
            <rect x="38" y="24" width="44" height="7" rx="2" class="fill-white" />
            <rect x="30" y="35" width="60" height="4" rx="2" class="fill-stone-100" />
            <rect x="46" y="45" width="28" height="8" rx="3" class="fill-brand-400" />
            @break

        @case('split')
            <rect x="10" y="18" width="42" height="7" rx="2" class="fill-stone-400" />
            <rect x="10" y="30" width="46" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="37" width="40" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="48" width="24" height="8" rx="3" class="fill-brand-400" />
            <rect x="64" y="10" width="48" height="52" rx="4" class="fill-stone-300" />
            @break

        @case('text')
            <rect x="10" y="12" width="40" height="7" rx="2" class="fill-stone-400" />
            <rect x="10" y="26" width="100" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="34" width="96" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="42" width="100" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="50" width="70" height="4" rx="2" class="fill-stone-300" />
            @break

        @case('cards')
            <rect x="40" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([8, 44, 80] as $x)
                <rect x="{{ $x }}" y="22" width="32" height="42" rx="3" class="fill-white stroke-stone-300" />
                <rect x="{{ $x + 5 }}" y="28" width="18" height="4" rx="2" class="fill-stone-400" />
                <rect x="{{ $x + 5 }}" y="36" width="22" height="3" rx="1.5" class="fill-stone-300" />
                <rect x="{{ $x + 5 }}" y="42" width="20" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            @break

        @case('icons')
            <rect x="40" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([24, 60, 96] as $x)
                <circle cx="{{ $x }}" cy="32" r="7" class="fill-brand-300" />
                <rect x="{{ $x - 12 }}" y="45" width="24" height="4" rx="2" class="fill-stone-400" />
                <rect x="{{ $x - 14 }}" y="53" width="28" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            @break

        @case('list')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([22, 34, 46, 58] as $y)
                <circle cx="14" cy="{{ $y + 2 }}" r="3" class="fill-brand-300" />
                <rect x="22" y="{{ $y }}" width="{{ $y % 24 === 22 ? 80 : 64 }}" height="4" rx="2" class="fill-stone-300" />
            @endforeach
            @break

        @case('grid')
            @foreach ([8, 44, 80] as $x)
                @foreach ([8, 38] as $y)
                    <rect x="{{ $x }}" y="{{ $y }}" width="32" height="26" rx="3" class="fill-stone-300" />
                @endforeach
            @endforeach
            @break

        @case('form')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            <rect x="10" y="20" width="48" height="9" rx="2" class="fill-white stroke-stone-300" />
            <rect x="62" y="20" width="48" height="9" rx="2" class="fill-white stroke-stone-300" />
            <rect x="10" y="33" width="100" height="18" rx="2" class="fill-white stroke-stone-300" />
            <rect x="10" y="56" width="28" height="9" rx="3" class="fill-brand-400" />
            @break

        @case('footer')
            <rect x="0" y="38" width="120" height="34" class="fill-stone-300" />
            @foreach ([44, 56, 68, 80] as $x)
                <circle cx="{{ $x - 2 }}" cy="50" r="4" class="fill-stone-500" />
            @endforeach
            <rect x="34" y="60" width="52" height="3" rx="1.5" class="fill-stone-400" />
            @break

        @case('accordion')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([20, 32, 44, 56] as $y)
                <rect x="10" y="{{ $y }}" width="100" height="9" rx="2" class="fill-white stroke-stone-300" />
                <rect x="15" y="{{ $y + 3 }}" width="{{ $y === 20 ? 54 : 44 }}" height="3" rx="1.5" class="fill-stone-400" />
                <circle cx="103" cy="{{ $y + 4.5 }}" r="2.5" class="fill-brand-300" />
            @endforeach
            @break

        @case('columns')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([10, 64] as $x)
                @foreach ([22, 46] as $y)
                    <rect x="{{ $x }}" y="{{ $y }}" width="34" height="4" rx="2" class="fill-stone-400" />
                    <rect x="{{ $x }}" y="{{ $y + 8 }}" width="46" height="3" rx="1.5" class="fill-stone-300" />
                    <rect x="{{ $x }}" y="{{ $y + 14 }}" width="38" height="3" rx="1.5" class="fill-stone-300" />
                @endforeach
            @endforeach
            @break

        @case('band')
            <rect x="0" y="18" width="120" height="36" class="fill-brand-300" />
            @foreach ([18, 46, 74, 102] as $x)
                <rect x="{{ $x - 9 }}" y="27" width="18" height="9" rx="2" class="fill-white" />
                <rect x="{{ $x - 11 }}" y="41" width="22" height="3" rx="1.5" class="fill-brand-100" />
            @endforeach
            @break

        @case('boxed')
            <rect x="12" y="10" width="96" height="52" rx="5" class="fill-white stroke-stone-300" />
            <rect x="22" y="20" width="44" height="7" rx="2" class="fill-stone-400" />
            <rect x="22" y="32" width="52" height="4" rx="2" class="fill-stone-300" />
            <rect x="22" y="44" width="28" height="9" rx="3" class="fill-brand-400" />
            <rect x="80" y="18" width="20" height="36" rx="3" class="fill-stone-300" />
            @break

        @case('masonry')
            @foreach ([[8, 8, 30], [8, 42, 22], [44, 8, 20], [44, 32, 32], [80, 8, 36], [80, 48, 16]] as [$x, $y, $height])
                <rect x="{{ $x }}" y="{{ $y }}" width="32" height="{{ $height }}" rx="3" class="fill-stone-300" />
            @endforeach
            @break

        @case('carousel')
            <rect x="8" y="12" width="44" height="40" rx="3" class="fill-stone-300" />
            <rect x="58" y="12" width="44" height="40" rx="3" class="fill-stone-300" />
            <rect x="108" y="12" width="12" height="40" rx="3" class="fill-stone-200" />
            <circle cx="92" cy="62" r="4" class="fill-white stroke-stone-300" />
            <circle cx="104" cy="62" r="4" class="fill-brand-400" />
            @break

        @case('row')
            <rect x="40" y="14" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([10, 38, 66, 94] as $x)
                <rect x="{{ $x }}" y="34" width="16" height="10" rx="2" class="fill-stone-300" />
            @endforeach
            @break

        @case('form-split')
            <rect x="10" y="12" width="36" height="6" rx="2" class="fill-stone-400" />
            <rect x="10" y="23" width="40" height="3" rx="1.5" class="fill-stone-300" />
            @foreach ([34, 44, 54] as $y)
                <circle cx="13" cy="{{ $y + 1.5 }}" r="3" class="fill-brand-300" />
                <rect x="20" y="{{ $y }}" width="26" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            <rect x="58" y="8" width="54" height="56" rx="3" class="fill-white stroke-stone-300" />
            <rect x="63" y="14" width="44" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="63" y="25" width="44" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="63" y="36" width="44" height="12" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="63" y="52" width="20" height="7" rx="2" class="fill-brand-400" />
            @break

        @case('chat-band')
            <rect x="8" y="18" width="104" height="36" rx="4" class="fill-white stroke-stone-300" />
            <rect x="16" y="27" width="40" height="6" rx="2" class="fill-stone-400" />
            <rect x="16" y="38" width="52" height="3" rx="1.5" class="fill-stone-300" />
            <rect x="78" y="30" width="26" height="12" rx="3" class="fill-brand-400" />
            <circle cx="84" cy="36" r="2.5" class="fill-white" />
            @break

        @case('floating')
            <rect x="10" y="10" width="64" height="6" rx="2" class="fill-stone-300" />
            <rect x="10" y="21" width="80" height="4" rx="2" class="fill-stone-200" />
            <rect x="10" y="29" width="72" height="4" rx="2" class="fill-stone-200" />
            <rect x="10" y="37" width="60" height="4" rx="2" class="fill-stone-200" />
            <circle cx="102" cy="56" r="9" class="fill-brand-400" />
            <circle cx="102" cy="56" r="3.5" class="fill-white" />
            @break

        @case('form-band')
            <rect x="0" y="16" width="120" height="40" class="fill-brand-300" />
            <rect x="8" y="26" width="30" height="6" rx="2" class="fill-white" />
            <rect x="8" y="36" width="24" height="3" rx="1.5" class="fill-brand-100" />
            <rect x="46" y="30" width="22" height="9" rx="2" class="fill-white" />
            <rect x="71" y="30" width="22" height="9" rx="2" class="fill-white" />
            <rect x="96" y="30" width="16" height="9" rx="3" class="fill-stone-700" />
            @break

        @case('form-card')
            <rect x="30" y="6" width="60" height="60" rx="4" class="fill-white stroke-stone-300" />
            <rect x="44" y="12" width="32" height="5" rx="2" class="fill-stone-400" />
            <rect x="36" y="23" width="48" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="36" y="34" width="48" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="36" y="45" width="48" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="48" y="56" width="24" height="6" rx="2" class="fill-brand-400" />
            @break

        @case('form-steps')
            <rect x="20" y="8" width="80" height="58" rx="4" class="fill-white stroke-stone-300" />
            <rect x="28" y="14" width="20" height="3" rx="1.5" class="fill-brand-400" />
            <rect x="50" y="14" width="20" height="3" rx="1.5" class="fill-stone-300" />
            <rect x="72" y="14" width="20" height="3" rx="1.5" class="fill-stone-300" />
            <rect x="28" y="23" width="30" height="4" rx="2" class="fill-stone-400" />
            <rect x="28" y="31" width="64" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="28" y="42" width="64" height="7" rx="2" class="fill-stone-100 stroke-stone-300" />
            <rect x="70" y="54" width="22" height="7" rx="2" class="fill-brand-400" />
            @break

        @case('timeline')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            <rect x="15" y="20" width="2" height="46" class="fill-stone-300" />
            @foreach ([22, 37, 52] as $y)
                <circle cx="16" cy="{{ $y + 2 }}" r="3.5" class="fill-brand-400" />
                <rect x="26" y="{{ $y }}" width="22" height="3" rx="1.5" class="fill-brand-300" />
                <rect x="26" y="{{ $y + 6 }}" width="{{ $y === 37 ? 58 : 70 }}" height="4" rx="2" class="fill-stone-300" />
            @endforeach
            @break

        @case('chips')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([[10, 22, 26], [40, 22, 34], [78, 22, 30], [10, 36, 38], [52, 36, 22], [78, 36, 28], [10, 50, 30], [44, 50, 36]] as [$x, $y, $width])
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $width }}" height="9" rx="4.5" class="fill-white stroke-stone-300" />
            @endforeach
            @break

        @case('bars')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([[10, 22, 4], [64, 22, 3], [10, 44, 5], [64, 44, 2]] as [$x, $y, $level])
                <rect x="{{ $x }}" y="{{ $y }}" width="26" height="4" rx="2" class="fill-stone-400" />
                @for ($step = 0; $step < 5; $step++)
                    <rect x="{{ $x + $step * 9.4 }}" y="{{ $y + 9 }}" width="8" height="4" rx="2" @class(['fill-brand-400' => $step < $level, 'fill-stone-200' => $step >= $level]) />
                @endfor
            @endforeach
            @break

        @case('pricing-cards')
            <rect x="40" y="6" width="40" height="5" rx="2" class="fill-stone-400" />
            @foreach ([8, 44, 80] as $x)
                <rect x="{{ $x }}" y="17" width="32" height="49" rx="3" @class(['fill-white', 'stroke-brand-400' => $x === 44, 'stroke-stone-300' => $x !== 44]) />
                <rect x="{{ $x + 5 }}" y="22" width="16" height="3" rx="1.5" class="fill-stone-400" />
                <rect x="{{ $x + 5 }}" y="29" width="20" height="6" rx="2" class="fill-stone-500" />
                <rect x="{{ $x + 5 }}" y="40" width="22" height="2.5" rx="1.25" class="fill-stone-300" />
                <rect x="{{ $x + 5 }}" y="45" width="18" height="2.5" rx="1.25" class="fill-stone-300" />
                <rect x="{{ $x + 5 }}" y="55" width="22" height="6" rx="2" @class(['fill-brand-400' => $x === 44, 'fill-stone-200' => $x !== 44]) />
            @endforeach
            <rect x="50" y="14" width="20" height="5" rx="2.5" class="fill-brand-400" />
            @break

        @case('table')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            <rect x="10" y="20" width="100" height="46" rx="3" class="fill-white stroke-stone-300" />
            <rect x="10.5" y="20.5" width="99" height="8" rx="2.5" class="fill-stone-100" />
            @foreach ([34, 46, 58] as $y)
                <rect x="16" y="{{ $y - 1 }}" width="{{ $y === 46 ? 38 : 46 }}" height="4" rx="2" class="fill-stone-400" />
                <rect x="84" y="{{ $y - 1 }}" width="20" height="4" rx="2" class="fill-stone-500" />
            @endforeach
            <line x1="10" y1="40" x2="110" y2="40" class="stroke-stone-200" />
            <line x1="10" y1="52" x2="110" y2="52" class="stroke-stone-200" />
            @break

        @case('prose')
            <rect x="34" y="8" width="52" height="6" rx="2" class="fill-stone-400" />
            <rect x="24" y="20" width="72" height="3" rx="1.5" class="fill-stone-300" />
            <rect x="24" y="26" width="68" height="3" rx="1.5" class="fill-stone-300" />
            <rect x="24" y="35" width="34" height="4" rx="2" class="fill-stone-400" />
            @foreach ([44, 51, 58] as $y)
                <circle cx="27" cy="{{ $y + 1.5 }}" r="1.5" class="fill-brand-400" />
                <rect x="32" y="{{ $y }}" width="{{ $y === 51 ? 50 : 58 }}" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            @break

        @case('two-columns')
            <rect x="10" y="12" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([24, 30, 36, 42] as $y)
                <rect x="10" y="{{ $y }}" width="{{ $y === 42 ? 36 : 48 }}" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            @foreach ([50, 56] as $y)
                <circle cx="12" cy="{{ $y + 1.5 }}" r="1.5" class="fill-brand-400" />
                <rect x="17" y="{{ $y }}" width="36" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            <rect x="66" y="12" width="46" height="48" rx="4" class="fill-stone-300" />
            @break

        @case('process-steps')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            <line x1="22" y1="32" x2="98" y2="32" class="stroke-stone-300" stroke-width="1.5" />
            @foreach ([16, 42, 68, 94] as $x)
                <circle cx="{{ $x + 6 }}" cy="32" r="6" class="fill-brand-400" />
                <rect x="{{ $x }}" y="44" width="18" height="4" rx="2" class="fill-stone-400" />
                <rect x="{{ $x }}" y="52" width="20" height="3" rx="1.5" class="fill-stone-300" />
            @endforeach
            @break

        @case('team-grid')
            <rect x="40" y="6" width="40" height="5" rx="2" class="fill-stone-400" />
            @foreach ([8, 44, 80] as $x)
                <rect x="{{ $x }}" y="16" width="32" height="50" rx="3" class="fill-white stroke-stone-300" />
                <rect x="{{ $x + 0.5 }}" y="16.5" width="31" height="26" rx="2.5" class="fill-stone-300" />
                <circle cx="{{ $x + 16 }}" cy="27" r="6" class="fill-stone-200" />
                <rect x="{{ $x + 5 }}" y="47" width="18" height="4" rx="2" class="fill-stone-400" />
                <rect x="{{ $x + 5 }}" y="54" width="14" height="3" rx="1.5" class="fill-brand-300" />
                <rect x="{{ $x + 5 }}" y="60" width="22" height="2.5" rx="1.25" class="fill-stone-300" />
            @endforeach
            @break

        @case('team-list')
            <rect x="10" y="8" width="40" height="6" rx="2" class="fill-stone-400" />
            @foreach ([10, 64] as $x)
                @foreach ([22, 46] as $y)
                    <circle cx="{{ $x + 8 }}" cy="{{ $y + 8 }}" r="8" class="fill-stone-300" />
                    <rect x="{{ $x + 20 }}" y="{{ $y + 2 }}" width="22" height="4" rx="2" class="fill-stone-400" />
                    <rect x="{{ $x + 20 }}" y="{{ $y + 9 }}" width="14" height="3" rx="1.5" class="fill-brand-300" />
                    <rect x="{{ $x + 20 }}" y="{{ $y + 15 }}" width="26" height="2.5" rx="1.25" class="fill-stone-300" />
                @endforeach
            @endforeach
            @break

        @case('slider-fade')
            <rect x="14" y="10" width="100" height="56" rx="4" class="fill-stone-200" />
            <rect x="6" y="6" width="108" height="60" rx="4" class="fill-stone-300" />
            <rect x="38" y="20" width="44" height="7" rx="2" class="fill-white" />
            <rect x="30" y="31" width="60" height="4" rx="2" class="fill-stone-100" />
            <rect x="46" y="40" width="28" height="7" rx="3" class="fill-brand-400" />
            <rect x="52" y="56" width="8" height="3" rx="1.5" class="fill-white" />
            <circle cx="65" cy="57.5" r="1.5" class="fill-stone-100" />
            <circle cx="70" cy="57.5" r="1.5" class="fill-stone-100" />
            @break

        @case('slider-slide')
            <rect x="6" y="6" width="94" height="60" rx="4" class="fill-stone-300" />
            <rect x="104" y="6" width="16" height="60" rx="4" class="fill-stone-200" />
            <rect x="31" y="20" width="44" height="7" rx="2" class="fill-white" />
            <rect x="25" y="31" width="56" height="4" rx="2" class="fill-stone-100" />
            <rect x="39" y="40" width="28" height="7" rx="3" class="fill-brand-400" />
            <circle cx="40" cy="57.5" r="3.5" class="fill-white" />
            <rect x="47" y="56" width="8" height="3" rx="1.5" class="fill-white" />
            <circle cx="60" cy="57.5" r="1.5" class="fill-stone-100" />
            <circle cx="66" cy="57.5" r="3.5" class="fill-white" />
            @break

        @default
            <rect x="10" y="10" width="100" height="30" rx="3" class="fill-stone-300" />
            <rect x="10" y="46" width="70" height="4" rx="2" class="fill-stone-300" />
            <rect x="10" y="54" width="54" height="4" rx="2" class="fill-stone-300" />
    @endswitch
</svg>

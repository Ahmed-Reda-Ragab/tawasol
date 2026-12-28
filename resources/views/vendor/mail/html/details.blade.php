{{--
    Label and value rows in an email: <x-mail::details :rows="[['label' => …, 'value' => …, 'ltr' => false]]" />
    For visitor text. Both are escaped, and line breaks become <br> on a single
    line, so the table stays one HTML block that Markdown never reads: a value
    cannot add links, headings or emphasis. ltr marks emails and phone numbers.
--}}
@props(['rows' => []])
@php($align = \App\Enums\Locale::current()->direction() === 'rtl' ? 'right' : 'left')
<table class="details" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin: 0 0 24px; border-collapse: collapse;">
@foreach ($rows as $row)
<tr><th align="{{ $align }}" valign="top" width="35%" dir="auto" style="padding: 8px; border-bottom: 1px solid #e7e5e4; color: #78716c; font-size: 14px; font-weight: 500;">{{ $row['label'] }}</th><td align="{{ $align }}" valign="top" dir="{{ ($row['ltr'] ?? false) ? 'ltr' : 'auto' }}" style="padding: 8px; border-bottom: 1px solid #e7e5e4; color: #1c1917; font-size: 14px; word-break: break-word;">{!! implode('<br>', array_map(e(...), preg_split('/\R/u', (string) $row['value']) ?: [])) !!}</td></tr>
@endforeach
</table>

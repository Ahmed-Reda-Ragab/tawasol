{{-- The auto-reply to a visitor (AutoReplyMail). The owner's text is escaped and kept on one HTML line, with <br> for its line breaks, so Markdown never reads it. --}}
<x-mail::message>
# {{ $heading }}

<div dir="auto" style="margin: 0 0 24px; color: #1c1917; font-size: 16px; line-height: 1.6;">{!! implode('<br>', array_map(e(...), $lines)) !!}</div>

{{ $footer }}
</x-mail::message>

{{--
    The owner's photo, or their initial on a tinted tile when there is none.
    $site, $class (size and shape), $initialClass (text size of the initial).
--}}
@if ($site->profile?->avatarUrl)
    <img src="{{ $site->profile->avatarUrl }}" alt="{{ $site->profile->name }}" class="{{ $class }} object-cover">
@elseif ($site->profile)
    <div class="{{ $class }} flex items-center justify-center bg-primary/10 font-heading font-bold text-primary {{ $initialClass ?? 'text-4xl' }}" aria-hidden="true">{{ $site->profile->initials() }}</div>
@endif

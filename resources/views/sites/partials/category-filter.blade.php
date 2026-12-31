{{--
    Chips that show the items of one category (siteCategoryFilter), hidden without JS so every
    item shows. Each item carries data-category and x-show="shows($el.dataset.category)".

    $categories (list<string>), $locale.
--}}
@php
    $chip = 'rounded-site border border-line bg-page px-4 py-2 text-sm font-medium transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-on-primary';
@endphp

<div role="group" aria-label="{{ __('site.portfolio.filter', [], $locale) }}" hidden x-bind:hidden="false" class="flex flex-wrap gap-2">
    <button type="button" data-category="" x-on:click="choose($el.dataset.category)" x-bind:aria-pressed="isActive($el.dataset.category).toString()" class="{{ $chip }}">{{ __('site.portfolio.all', [], $locale) }}</button>
    @foreach ($categories as $category)
        <button type="button" data-category="{{ $category }}" x-on:click="choose($el.dataset.category)" x-bind:aria-pressed="isActive($el.dataset.category).toString()" dir="auto" class="{{ $chip }}">{{ $category }}</button>
    @endforeach
</div>

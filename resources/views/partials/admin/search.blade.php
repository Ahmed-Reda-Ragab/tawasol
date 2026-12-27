{{-- Search box above an admin list. Expects $term and $label. --}}
<form method="GET" role="search" class="flex flex-wrap items-end gap-2">
    <div class="w-full sm:w-80">
        <x-ui.input name="q" type="search" :label="$label" :value="$term" autocomplete="off" />
    </div>
    <x-ui.button type="submit" variant="secondary">{{ __('admin.search') }}</x-ui.button>
    @if ($term !== '')
        <x-ui.button :href="url()->current()" variant="ghost">{{ __('admin.clear_search') }}</x-ui.button>
    @endif
</form>

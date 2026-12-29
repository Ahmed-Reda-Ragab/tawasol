{{--
    Tells the owner their workspace is being deleted (P3-13): its websites are offline and it
    will be deleted on the date shown, unless they keep it from the account settings.
    $workspacePurgeAfter comes from the Workspace module's view composer (WorkspaceServiceProvider).
--}}
@if (($workspacePurgeAfter ?? null) !== null)
    <div role="alert" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <x-ui.icon name="warning" class="size-5" />
        <p class="flex-1">{{ __('data.deletion.banner', ['date' => \App\Support\Localization\LocalizedFormatter::current()->date($workspacePurgeAfter)]) }}</p>
        <a href="{{ route('settings.account') }}#workspace-deletion" class="font-medium underline underline-offset-2 hover:text-red-950 focus-visible:outline-2 focus-visible:outline-red-700">{{ __('data.deletion.banner_action') }}</a>
    </div>
@endif

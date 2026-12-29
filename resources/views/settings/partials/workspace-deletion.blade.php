{{--
    Deleting the workspace, and the account with its last workspace (P3-13): with the owner's
    password, then a grace period during which the websites are offline and the owner can keep
    it. Workspace\Http\Controllers\WorkspaceDeletionController. Included by settings.account.
--}}
@php
    $deletionTitle = $deletesAccount ? __('data.deletion.title_account') : __('data.deletion.title');
@endphp

<div id="workspace-deletion" class="scroll-mt-6">
    @if ($purgeAfter !== null)
        <form method="POST" action="{{ route('settings.workspace.deletion.destroy') }}">
            @csrf
            @method('DELETE')

            <x-ui.card :title="__('data.deletion.pending_title')">
                <p class="text-sm text-stone-700">{{ __('data.deletion.pending', ['date' => \App\Support\Localization\LocalizedFormatter::current()->date($purgeAfter)]) }}</p>
                @if ($deletesAccount)
                    <p class="mt-2 text-sm text-stone-700">{{ __('data.deletion.pending_account') }}</p>
                @endif

                <x-slot:footer>
                    <x-ui.button type="submit">{{ __('data.deletion.cancel') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </form>
    @else
        <form method="POST" action="{{ route('settings.workspace.deletion.store') }}">
            @csrf

            <x-ui.card :title="$deletionTitle" :description="__('data.deletion.description', ['days' => $graceDays])">
                <ul class="list-disc space-y-1 ps-5 text-sm text-stone-700">
                    <li>{{ __('data.deletion.offline') }}</li>
                    <li>{{ __('data.deletion.deleted', ['days' => $graceDays]) }}</li>
                    @if ($deletesAccount)
                        <li>{{ __('data.deletion.account') }}</li>
                    @endif
                    <li>
                        {{ __('data.deletion.export_first') }}
                        <a href="{{ route('settings.data') }}" class="font-medium text-stone-900 underline underline-offset-2">{{ __('data.title') }}</a>
                    </li>
                </ul>

                <div class="mt-5 grid gap-5 sm:max-w-md">
                    <x-ui.input name="password" id="workspace-deletion-password" type="password" bag="workspaceDeletion" :label="__('data.deletion.password')" required autocomplete="current-password" />
                </div>

                <x-slot:footer>
                    <x-ui.button type="submit" variant="danger" icon="trash">{{ $deletionTitle }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </form>
    @endif
</div>

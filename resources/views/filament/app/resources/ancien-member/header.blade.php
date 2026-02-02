<div class="flex flex-col gap-y-6">
    <div>
        <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
            {{ __('sport.former_members') }}
        </h1>
    </div>

    <div class="rounded-lg border border-warning-300 bg-warning-50 p-4 dark:border-warning-600 dark:bg-warning-900/20">
        <div class="flex">
            <div class="flex-shrink-0">
                <x-heroicon-s-information-circle class="h-5 w-5 text-warning-500" />
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-warning-800 dark:text-warning-200">
                    {{ __('sport.former_members_info_title') }}
                </h3>
                <div class="mt-2 text-sm text-warning-700 dark:text-warning-300">
                    <ul class="list-disc space-y-1 pl-5">
                        <li>{{ __('sport.former_members_info_1') }}</li>
                        <li>{{ __('sport.former_members_info_2') }}</li>
                        <li>{{ __('sport.former_members_info_3') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

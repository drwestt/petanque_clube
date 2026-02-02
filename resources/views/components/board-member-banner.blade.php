@if(session()->has('board_member_id'))
    @php
        $boardMember = \App\Models\BoardMember::find(session('board_member_id'));
        $role = $boardMember?->role_display ?? session('board_member_role');
    @endphp
    <div class="bg-indigo-600 text-white">
        <div class="mx-auto max-w-7xl py-2 px-3 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between">
                <div class="flex w-0 flex-1 items-center">
                    <span class="flex rounded-lg bg-indigo-800 p-1">
                        <x-heroicon-o-user-circle class="h-5 w-5 text-white" />
                    </span>
                    <p class="ml-3 truncate font-medium text-sm">
                        <span>{{ __('sport.logged_in_as_board_member', ['role' => $role]) }}</span>
                        @if(!session('board_member_can_access_budget'))
                            <span class="ml-2 text-indigo-200">({{ __('sport.budget_access_restricted') }})</span>
                        @endif
                    </p>
                </div>
                <div class="order-2 flex-shrink-0 sm:order-3 sm:ml-3">
                    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="inline">
                        @csrf
                        <button type="submit" class="-mr-1 flex rounded-md p-1 hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-white sm:-mr-2">
                            <span class="text-sm font-medium">{{ __('sport.logout') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="space-y-6">
    {{-- Stats globales --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-primary-600">{{ $totalMembers }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.total_members') }}</div>
        </div>
        <div class="bg-green-100 dark:bg-green-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-green-600">{{ $activeMembers }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.active_members') }}</div>
        </div>
        <div class="bg-blue-100 dark:bg-blue-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-blue-600">{{ $licensedMembers }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.licensed_members') }}</div>
        </div>
        <div class="bg-purple-100 dark:bg-purple-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-purple-600">{{ $totalGamesPlayed }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.total_games_played') }}</div>
        </div>
        <div class="bg-yellow-100 dark:bg-yellow-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-yellow-600">{{ $totalGamesWon }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.total_games_won') }}</div>
        </div>
        <div class="bg-indigo-100 dark:bg-indigo-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-indigo-600">{{ $avgRating }}</div>
            <div class="text-sm text-gray-500">{{ __('sport.avg_rating') }}</div>
        </div>
    </div>

    {{-- Stats par niveau --}}
    <div>
        <h3 class="text-lg font-semibold mb-3">{{ __('sport.stats_by_level') }}</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="text-left py-2 px-3">{{ __('sport.level') }}</th>
                        <th class="text-center py-2 px-3">{{ __('sport.members') }}</th>
                        <th class="text-center py-2 px-3">{{ __('sport.games_played') }}</th>
                        <th class="text-center py-2 px-3">{{ __('sport.games_won') }}</th>
                        <th class="text-center py-2 px-3">{{ __('sport.win_rate') }}</th>
                        <th class="text-center py-2 px-3">{{ __('sport.avg_rating') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statsByLevel as $stat)
                        <tr class="border-b dark:border-gray-700">
                            <td class="py-2 px-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @switch($stat['level'])
                                        @case('beginner') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400 @break
                                        @case('intermediate') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400 @break
                                        @case('advanced') bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400 @break
                                        @case('pro') bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400 @break
                                        @default bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400
                                    @endswitch
                                ">
                                    @switch($stat['level'])
                                        @case('beginner') {{ __('sport.beginner') }} @break
                                        @case('intermediate') {{ __('sport.intermediate') }} @break
                                        @case('advanced') {{ __('sport.advanced') }} @break
                                        @case('pro') {{ __('sport.professional') }} @break
                                        @default {{ __('sport.not_defined') }}
                                    @endswitch
                                </span>
                            </td>
                            <td class="text-center py-2 px-3 font-medium">{{ $stat['count'] }}</td>
                            <td class="text-center py-2 px-3">{{ $stat['games_played'] }}</td>
                            <td class="text-center py-2 px-3">{{ $stat['games_won'] }}</td>
                            <td class="text-center py-2 px-3">
                                <span class="{{ $stat['win_rate'] >= 50 ? 'text-green-600' : 'text-gray-500' }}">
                                    {{ $stat['win_rate'] }}%
                                </span>
                            </td>
                            <td class="text-center py-2 px-3 font-medium">{{ $stat['avg_rating'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-gray-500">{{ __('sport.no_data') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Stats par genre --}}
    <div>
        <h3 class="text-lg font-semibold mb-3">{{ __('sport.stats_by_gender') }}</h3>
        <div class="grid grid-cols-3 gap-4">
            @foreach($statsByGender as $stat)
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3 text-center">
                    <div class="text-xl font-bold">{{ $stat['count'] }}</div>
                    <div class="text-sm text-gray-500">
                        @switch($stat['gender'])
                            @case('male') {{ __('sport.male') }} @break
                            @case('female') {{ __('sport.female') }} @break
                            @case('other') {{ __('sport.other') }} @break
                            @default {{ __('sport.not_defined') }}
                        @endswitch
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        {{ __('sport.avg_rating') }}: {{ $stat['avg_rating'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

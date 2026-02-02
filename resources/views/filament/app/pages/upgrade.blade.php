<x-filament-panels::page>
    <div class="max-w-4xl mx-auto">
        {{-- Current Plan Info --}}
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-xl p-6 mb-8">
            <div class="flex items-center gap-3 mb-4">
                <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-yellow-600 dark:text-yellow-400" />
                <h3 class="text-lg font-semibold text-yellow-800 dark:text-yellow-200">{{ __('sport.plan_free') }}</h3>
            </div>
            <p class="text-yellow-700 dark:text-yellow-300 mb-4">
                {{ __('sport.you_are_using_free') }}
            </p>
            <div class="grid grid-cols-3 gap-4">
                @php $limits = $this->getFreeLimits(); $remaining = $this->getUserLimits(); @endphp
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $limits['max_members'] }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ __('sport.members_max') }}</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">{{ $remaining['members'] }} {{ __('sport.remaining') }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $limits['max_seasons'] }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ __('sport.seasons_max') }}</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">{{ $remaining['seasons'] }} {{ __('sport.remaining') }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $limits['max_lockers'] }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ __('sport.lockers_max') }}</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">{{ $remaining['lockers'] }} {{ __('sport.remaining') }}</div>
                </div>
            </div>
        </div>

        {{-- Pro Plan --}}
        <div class="bg-gradient-to-br from-primary-500 to-primary-700 rounded-xl p-8 text-white mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-bold">{{ __('sport.plan_pro') }}</h2>
                    <p class="text-primary-100">{{ __('sport.unlock_all_features') }}</p>
                </div>
                <div class="text-right">
                    <div class="text-4xl font-bold">{{ number_format($this->getProPrice(), 0) }}€</div>
                    <div class="text-primary-100">{{ __('sport.per_month') }}</div>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4 mb-8">
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.members') }} {{ __('sport.unlimited') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.seasons') }} {{ __('sport.unlimited') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.lockers') }} {{ __('sport.unlimited') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.budget_management') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.budget_print') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.member_cards_print') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.data_export') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-300" />
                    <span>{{ __('sport.priority_support') }}</span>
                </div>
            </div>
        </div>

        {{-- How to Upgrade --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-8">
            <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">{{ __('sport.how_to_upgrade') }}</h3>

            <div class="grid md:grid-cols-2 gap-8">
                {{-- Option 1: Contact --}}
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                            <x-heroicon-o-envelope class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-white">{{ __('sport.contact_us') }}</h4>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">
                        {{ __('sport.contact_us_desc') }}
                    </p>
                    <a href="mailto:{{ $this->getContactEmail() }}?subject={{ urlencode(__('sport.email_subject')) }}&body={{ urlencode(__('sport.email_body', ['email' => auth()->user()->email, 'club' => auth()->user()->club_name])) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                        <x-heroicon-o-envelope class="w-4 h-4" />
                        {{ __('sport.send_email') }}
                    </a>
                </div>

                {{-- Option 2: PayPal --}}
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-yellow-600 dark:text-yellow-400" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944 3.72a.77.77 0 0 1 .757-.641h6.175c2.09 0 3.748.454 4.93 1.35 1.26.956 1.86 2.387 1.784 4.255-.152 3.741-2.614 5.816-6.396 5.816H9.63a.77.77 0 0 0-.757.64l-1.797 6.197zM19.95 7.756c.152-3.741-2.09-5.687-6.396-5.687H7.38a1.283 1.283 0 0 0-1.264 1.073L3.01 20.019a1.07 1.07 0 0 0 1.057 1.236h4.606l-.758 2.61a.893.893 0 0 0 .882 1.031h3.648c.44 0 .816-.32.883-.754l.866-3.254a.516.516 0 0 1 .504-.433h1.17c3.782 0 6.244-2.075 6.396-5.816.076-1.868-.524-3.299-1.784-4.255-.23-.174-.476-.328-.736-.464.606-.935.899-2.038.956-3.164z"/>
                            </svg>
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-white">{{ __('sport.pay_paypal') }}</h4>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">
                        {{ __('sport.paypal_desc') }}
                    </p>
                    <div class="text-sm text-gray-500 dark:text-gray-400 italic">
                        {{ __('sport.coming_soon') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Comparison Table --}}
        <div class="mt-8 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900 dark:text-white">{{ __('sport.feature') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-900 dark:text-white">{{ __('sport.plan_free') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-900 dark:text-white">{{ __('sport.plan_pro') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.members') }}</td>
                        <td class="px-6 py-4 text-center text-sm text-gray-900 dark:text-white">{{ $limits['max_members'] }}</td>
                        <td class="px-6 py-4 text-center text-sm text-green-600 dark:text-green-400 font-semibold">{{ __('sport.unlimited') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.seasons') }}</td>
                        <td class="px-6 py-4 text-center text-sm text-gray-900 dark:text-white">{{ $limits['max_seasons'] }}</td>
                        <td class="px-6 py-4 text-center text-sm text-green-600 dark:text-green-400 font-semibold">{{ __('sport.unlimited') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.lockers') }}</td>
                        <td class="px-6 py-4 text-center text-sm text-gray-900 dark:text-white">{{ $limits['max_lockers'] }}</td>
                        <td class="px-6 py-4 text-center text-sm text-green-600 dark:text-green-400 font-semibold">{{ __('sport.unlimited') }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.budget_management') }}</td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mx-auto" />
                        </td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mx-auto" />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.budget_print') }}</td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mx-auto" />
                        </td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mx-auto" />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.data_export') }}</td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mx-auto" />
                        </td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mx-auto" />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ __('sport.priority_support') }}</td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mx-auto" />
                        </td>
                        <td class="px-6 py-4 text-center">
                            <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mx-auto" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Membres du Bureau --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-user-group class="w-5 h-5 text-primary-500" />
                    {{ __('sport.help_board_members_title') }}
                </div>
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <p>{{ __('sport.help_board_members_intro') }}</p>

                <h4>{{ __('sport.help_how_it_works') }}</h4>
                <ul>
                    <li>{{ __('sport.help_board_step1') }}</li>
                    <li>{{ __('sport.help_board_step2') }}</li>
                    <li>{{ __('sport.help_board_step3') }}</li>
                </ul>

                <h4>{{ __('sport.help_roles') }}</h4>
                <ul>
                    <li><strong>{{ __('sport.role_president') }}</strong> - {{ __('sport.help_role_president_desc') }}</li>
                    <li><strong>{{ __('sport.role_treasurer') }}</strong> - {{ __('sport.help_role_treasurer_desc') }}</li>
                    <li><strong>{{ __('sport.role_secretary') }}</strong> - {{ __('sport.help_role_secretary_desc') }}</li>
                </ul>

                <div class="bg-warning-50 dark:bg-warning-900/20 border border-warning-200 dark:border-warning-800 rounded-lg p-4 mt-4">
                    <div class="flex items-start gap-3">
                        <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-warning-500 mt-0.5" />
                        <div>
                            <strong>{{ __('sport.help_important') }}</strong>
                            <p class="mt-1 text-sm">{{ __('sport.help_board_important_note') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Connexion des Membres du Bureau --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-key class="w-5 h-5 text-primary-500" />
                    {{ __('sport.help_board_login_title') }}
                </div>
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <p>{{ __('sport.help_board_login_intro') }}</p>

                <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-4 my-4">
                    <p class="font-medium mb-2">{{ __('sport.help_login_example') }}</p>
                    <ul class="text-sm">
                        <li><strong>Email :</strong> {{ __('sport.help_login_email_example') }}</li>
                        <li><strong>{{ __('sport.password') }} :</strong> {{ __('sport.help_login_password_example') }}</li>
                    </ul>
                </div>

                <p>{{ __('sport.help_board_login_banner') }}</p>
            </div>
        </x-filament::section>

        {{-- Accès au Budget --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-banknotes class="w-5 h-5 text-primary-500" />
                    {{ __('sport.help_budget_access_title') }}
                </div>
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <p>{{ __('sport.help_budget_intro') }}</p>

                <h4>{{ __('sport.help_budget_security') }}</h4>
                <ul>
                    <li>{{ __('sport.help_budget_security1') }}</li>
                    <li>{{ __('sport.help_budget_security2') }}</li>
                    <li>{{ __('sport.help_budget_security3') }}</li>
                </ul>

                <h4>{{ __('sport.help_budget_board_access') }}</h4>
                <p>{{ __('sport.help_budget_board_access_desc') }}</p>
            </div>
        </x-filament::section>

        {{-- Compétitions --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-trophy class="w-5 h-5 text-primary-500" />
                    {{ __('sport.help_competitions_title') }}
                </div>
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <p>{{ __('sport.help_competitions_intro') }}</p>

                <h4>{{ __('sport.help_competition_types') }}</h4>
                <ul>
                    <li><strong>{{ __('sport.help_type_poules') }}</strong> - {{ __('sport.help_type_poules_desc') }}</li>
                    <li><strong>{{ __('sport.help_type_elimination') }}</strong> - {{ __('sport.help_type_elimination_desc') }}</li>
                </ul>

                <h4>{{ __('sport.help_member_stats') }}</h4>
                <p>{{ __('sport.help_member_stats_desc') }}</p>
                <ul>
                    <li>{{ __('sport.help_stats_games_played') }}</li>
                    <li>{{ __('sport.help_stats_games_won') }}</li>
                    <li>{{ __('sport.help_stats_rating') }}</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

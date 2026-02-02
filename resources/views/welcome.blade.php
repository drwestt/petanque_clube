<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Petanque Club - {{ __('sport.landing_title') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <!-- Header -->
    <header class="bg-white dark:bg-gray-800 shadow-sm">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-2">
                    <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span class="text-xl font-bold text-gray-900 dark:text-white">Petanque Club</span>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Language Switcher -->
                    <div class="flex items-center space-x-2 mr-2">
                        <a href="/lang/fr" class="text-sm {{ app()->getLocale() === 'fr' ? 'font-bold text-emerald-600' : 'text-gray-500 hover:text-gray-700' }}">FR</a>
                        <span class="text-gray-300">|</span>
                        <a href="/lang/en" class="text-sm {{ app()->getLocale() === 'en' ? 'font-bold text-emerald-600' : 'text-gray-500 hover:text-gray-700' }}">EN</a>
                    </div>
                    <a href="/app/login" class="text-gray-600 dark:text-gray-300 hover:text-emerald-600">{{ __('sport.login') }}</a>
                    <a href="/app/register" class="bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700 transition">
                        {{ __('sport.free_trial') }}
                    </a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero -->
    <section class="py-20 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-4xl sm:text-5xl font-bold text-gray-900 dark:text-white mb-6">
                {{ __('sport.landing_title') }}
            </h1>
            <p class="text-xl text-gray-600 dark:text-gray-300 mb-8">
                {{ __('sport.landing_subtitle') }}
                <br>{{ __('sport.landing_subtitle2') }}
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="/app/register" class="bg-emerald-600 text-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-emerald-700 transition">
                    {{ __('sport.start_free') }}
                </a>
                <a href="#pricing" class="border-2 border-emerald-600 text-emerald-600 px-8 py-4 rounded-lg text-lg font-semibold hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition">
                    {{ __('sport.see_pricing') }}
                </a>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="py-16 bg-white dark:bg-gray-800">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center text-gray-900 dark:text-white mb-12">
                {{ __('sport.everything_you_need') }}
            </h2>
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.member_management') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300">{{ __('sport.member_management_desc') }}</p>
                </div>
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.budget_accounting') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300">{{ __('sport.budget_accounting_desc') }}</p>
                </div>
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.competitions_matches') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300">{{ __('sport.competitions_matches_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing -->
    <section id="pricing" class="py-20 px-4">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl font-bold text-center text-gray-900 dark:text-white mb-4">
                {{ __('sport.simple_pricing') }}
            </h2>
            <p class="text-center text-gray-600 dark:text-gray-300 mb-12">
                {{ __('sport.choose_plan') }}
            </p>

            <div class="grid md:grid-cols-3 gap-8 max-w-6xl mx-auto">
                <!-- Free Plan -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 border-2 border-gray-200 dark:border-gray-700">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">{{ __('sport.plan_free') }}</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">{{ __('sport.for_discovery') }}</p>
                    <div class="mb-6">
                        <span class="text-4xl font-bold text-gray-900 dark:text-white">0€</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ __('sport.per_month') }}</span>
                    </div>

                    <!-- Limites -->
                    <div class="mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.limits') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>20</strong>&nbsp;{{ __('sport.members_max_landing') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>2</strong>&nbsp;{{ __('sport.seasons') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>10</strong>&nbsp;{{ __('sport.lockers') }}
                            </li>
                        </ul>
                    </div>

                    <!-- Fonctionnalités -->
                    <div class="mb-8">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.feature') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.member_management') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.license_management') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.locker_management') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.full_budget') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.permanent_teams') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.competitions_melee') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.stock_merchandise') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.export_pdf_excel') }}
                            </li>
                            <li class="flex items-center text-gray-400 line-through">
                                <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.print_member_cards') }}
                            </li>
                        </ul>
                    </div>
                    <a href="/app/register" class="block w-full text-center py-3 px-4 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-semibold hover:border-emerald-600 hover:text-emerald-600 transition">
                        {{ __('sport.start_free') }}
                    </a>
                </div>

                <!-- Club Plan -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border-2 border-emerald-500 relative transform md:scale-105">
                    <div class="absolute -top-4 left-1/2 transform -translate-x-1/2">
                        <span class="bg-emerald-500 text-white px-4 py-1 rounded-full text-sm font-semibold">{{ __('sport.popular') }}</span>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">{{ __('sport.plan_club') }}</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">{{ __('sport.for_medium_clubs') }}</p>
                    <div class="mb-6">
                        <span class="text-4xl font-bold text-gray-900 dark:text-white">{{ number_format(\App\Enums\Plan::clubPrice(), 2, ',', ' ') }}€</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ __('sport.per_month') }}</span>
                    </div>

                    <!-- Limites -->
                    <div class="mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.limits') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>200</strong>&nbsp;{{ __('sport.members_max_landing') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>10</strong>&nbsp;{{ __('sport.seasons') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <strong>100</strong>&nbsp;{{ __('sport.lockers') }}
                            </li>
                        </ul>
                    </div>

                    <!-- Fonctionnalités -->
                    <div class="mb-8">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.all_features') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.member_management') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.license_management') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.locker_management') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.full_budget') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.permanent_teams') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.competitions_melee') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.stock_merchandise') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.export_pdf_excel') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.print_member_cards') }}
                            </li>
                        </ul>
                    </div>
                    <a href="/app/register" class="block w-full text-center py-3 px-4 bg-emerald-600 text-white rounded-lg font-semibold hover:bg-emerald-700 transition">
                        {{ __('sport.try_free') }}
                    </a>
                </div>

                <!-- Pro Plan -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 border-2 border-gray-200 dark:border-gray-700">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">{{ __('sport.plan_pro') }}</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">{{ __('sport.for_large_clubs') }}</p>
                    <div class="mb-6">
                        <span class="text-4xl font-bold text-gray-900 dark:text-white">{{ number_format(\App\Enums\Plan::proPrice(), 2, ',', ' ') }}€</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ __('sport.per_month') }}</span>
                    </div>

                    <!-- Limites -->
                    <div class="mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.limits') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.members_unlimited') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.seasons_unlimited') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.lockers_unlimited') }}
                            </li>
                        </ul>
                    </div>

                    <!-- Fonctionnalités -->
                    <div class="mb-8">
                        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase mb-3">{{ __('sport.all_club_plus') }}</p>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center text-gray-600 dark:text-gray-300">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.all_club_features') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.email_notifications') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.priority_support') }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.api_access') ?? 'API Access' }}
                            </li>
                            <li class="flex items-center text-gray-600 dark:text-gray-300 font-medium">
                                <svg class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                {{ __('sport.multi_admin') }}
                            </li>
                        </ul>
                    </div>
                    <a href="/app/register" class="block w-full text-center py-3 px-4 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-semibold hover:border-emerald-600 hover:text-emerald-600 transition">
                        {{ __('sport.start_now') }}
                    </a>
                </div>
            </div>

            <!-- Comparison note -->
            <p class="text-center text-gray-500 dark:text-gray-400 mt-8 text-sm">
                {{ __('sport.all_plans_include') }}
            </p>
        </div>
    </section>

    <!-- Petanque Section -->
    <section class="py-16 bg-white dark:bg-gray-800">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center text-gray-900 dark:text-white mb-4">
                {{ __('sport.dedicated_petanque') }}
            </h2>
            <p class="text-center text-gray-600 dark:text-gray-300 mb-12 max-w-2xl mx-auto">
                {{ __('sport.petanque_description') }}
            </p>
            <div class="flex justify-center mb-12">
                <svg class="w-32 h-32" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Boule de pétanque 1 (grise avec stries) -->
                    <circle cx="35" cy="40" r="22" fill="#6B7280"/>
                    <circle cx="35" cy="40" r="22" fill="url(#ballGradient1)"/>
                    <path d="M20 35 Q35 30 50 35" stroke="#4B5563" stroke-width="1.5" fill="none"/>
                    <path d="M20 40 Q35 35 50 40" stroke="#4B5563" stroke-width="1.5" fill="none"/>
                    <path d="M20 45 Q35 40 50 45" stroke="#4B5563" stroke-width="1.5" fill="none"/>
                    <circle cx="28" cy="32" r="4" fill="rgba(255,255,255,0.3)"/>

                    <!-- Boule de pétanque 2 (argentée) -->
                    <circle cx="65" cy="45" r="20" fill="#9CA3AF"/>
                    <circle cx="65" cy="45" r="20" fill="url(#ballGradient2)"/>
                    <path d="M52 40 Q65 36 78 40" stroke="#6B7280" stroke-width="1.5" fill="none"/>
                    <path d="M52 45 Q65 41 78 45" stroke="#6B7280" stroke-width="1.5" fill="none"/>
                    <path d="M52 50 Q65 46 78 50" stroke="#6B7280" stroke-width="1.5" fill="none"/>
                    <circle cx="58" cy="38" r="3" fill="rgba(255,255,255,0.4)"/>

                    <!-- Cochonnet (petit, orange/rouge) -->
                    <circle cx="50" cy="75" r="10" fill="#F59E0B"/>
                    <circle cx="50" cy="75" r="10" fill="url(#cochonnetGradient)"/>
                    <circle cx="46" cy="71" r="2" fill="rgba(255,255,255,0.4)"/>

                    <!-- Gradients -->
                    <defs>
                        <radialGradient id="ballGradient1" cx="30%" cy="30%" r="70%">
                            <stop offset="0%" stop-color="#9CA3AF"/>
                            <stop offset="100%" stop-color="#4B5563"/>
                        </radialGradient>
                        <radialGradient id="ballGradient2" cx="30%" cy="30%" r="70%">
                            <stop offset="0%" stop-color="#D1D5DB"/>
                            <stop offset="100%" stop-color="#6B7280"/>
                        </radialGradient>
                        <radialGradient id="cochonnetGradient" cx="30%" cy="30%" r="70%">
                            <stop offset="0%" stop-color="#FBBF24"/>
                            <stop offset="100%" stop-color="#D97706"/>
                        </radialGradient>
                    </defs>
                </svg>
            </div>
            <div class="grid md:grid-cols-3 gap-8 max-w-4xl mx-auto">
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-700 rounded-xl">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.position_pointeur') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300 text-sm">{{ __('sport.pointeur_desc') }}</p>
                </div>
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-700 rounded-xl">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.position_tireur') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300 text-sm">{{ __('sport.tireur_desc') }}</p>
                </div>
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-700 rounded-xl">
                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ __('sport.position_milieu') }}</h3>
                    <p class="text-gray-600 dark:text-gray-300 text-sm">{{ __('sport.milieu_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="py-20 px-4 bg-emerald-600">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl font-bold text-white mb-4">
                {{ __('sport.ready_to_simplify') }}
            </h2>
            <p class="text-emerald-100 text-lg mb-8">
                {{ __('sport.join_clubs') }}
            </p>
            <a href="/app/register" class="inline-block bg-white text-emerald-600 px-8 py-4 rounded-lg text-lg font-semibold hover:bg-emerald-50 transition">
                {{ __('sport.create_free_account') }}
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <span class="text-white font-bold text-lg">Petanque Club</span>
                    <p class="text-sm mt-1">© {{ date('Y') }} {{ __('sport.all_rights_reserved') }}</p>
                </div>
                <div class="flex space-x-6">
                    <a href="/app/login" class="hover:text-white transition">{{ __('sport.login') }}</a>
                    <a href="/app/register" class="hover:text-white transition">{{ __('sport.registration') }}</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>

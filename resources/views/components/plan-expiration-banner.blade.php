@php
    $user = auth()->user();
    $showAlert = false;
    $daysLeft = 0;

    if ($user && $user->plan_expires_at && $user->plan !== \App\Enums\Plan::FREE) {
        $expiresAt = $user->plan_expires_at;
        $daysLeft = now()->diffInDays($expiresAt, false);

        // Afficher l'alerte si moins de 30 jours avant expiration
        $showAlert = $daysLeft <= 30 && $daysLeft >= 0;
    }
@endphp

@if($showAlert)
    <div class="bg-warning-500 text-white">
        <div class="mx-auto max-w-7xl py-2 px-3 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between">
                <div class="flex w-0 flex-1 items-center">
                    <span class="flex rounded-lg bg-warning-600 p-1">
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5 text-white" />
                    </span>
                    <p class="ml-3 truncate font-medium text-sm">
                        @if($daysLeft <= 0)
                            <span>{{ __('sport.plan_expired_today') }}</span>
                        @elseif($daysLeft == 1)
                            <span>{{ __('sport.plan_expires_tomorrow') }}</span>
                        @elseif($daysLeft <= 7)
                            <span>{{ __('sport.plan_expires_days', ['days' => $daysLeft]) }}</span>
                        @else
                            <span>{{ __('sport.plan_expires_soon', ['days' => $daysLeft]) }}</span>
                        @endif
                    </p>
                </div>
                <div class="order-2 flex-shrink-0 sm:order-3 sm:ml-3">
                    <a href="{{ route('filament.app.pages.upgrade') }}" class="flex items-center justify-center rounded-md bg-white px-3 py-1 text-sm font-medium text-warning-600 shadow-sm hover:bg-warning-50">
                        {{ __('sport.renew_now') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif

@auth
    @if(!auth()->user()->hasVerifiedEmail())
        <div class="bg-amber-50 dark:bg-amber-900/20 border-b border-amber-200 dark:border-amber-800 px-4 py-3">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <span class="text-sm text-amber-800 dark:text-amber-200">
                        {{ __('app.email_not_verified') }}
                    </span>
                </div>
                <form action="{{ route('verification.send') }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 underline">
                        {{ __('app.resend_verification') }}
                    </button>
                </form>
            </div>
        </div>
    @endif
@endauth

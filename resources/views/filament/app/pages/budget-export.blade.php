<x-filament-panels::page>
    @if(!$this->passwordConfirmed)
        <x-filament::section>
            <div class="text-center py-8">
                <x-heroicon-o-lock-closed class="w-16 h-16 mx-auto text-warning-500 mb-4" />
                <h3 class="text-lg font-semibold mb-2">{{ __('sport.password_required') }}</h3>
                <p class="text-gray-500 dark:text-gray-400 mb-4">{{ __('sport.confirm_password_description') }}</p>
            </div>
        </x-filament::section>
    @else
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        @php
            $preview = $this->getPreviewData();
        @endphp

        <x-filament::section class="mt-6">
            <x-slot name="heading">
                Aperçu
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold">{{ $preview['count'] }}</div>
                    <div class="text-sm text-gray-500">Transactions</div>
                </div>
                <div class="bg-green-100 dark:bg-green-900 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-green-600 dark:text-green-400">{{ number_format($preview['income'], 2, ',', ' ') }} €</div>
                    <div class="text-sm text-gray-500">Entrées</div>
                </div>
                <div class="bg-red-100 dark:bg-red-900 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-red-600 dark:text-red-400">{{ number_format($preview['expense'], 2, ',', ' ') }} €</div>
                    <div class="text-sm text-gray-500">Sorties</div>
                </div>
                <div class="bg-blue-100 dark:bg-blue-900 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold {{ $preview['balance'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ number_format($preview['balance'], 2, ',', ' ') }} €
                    </div>
                    <div class="text-sm text-gray-500">Solde</div>
                </div>
            </div>

            <div class="mt-6 flex justify-center">
                <x-filament::button
                    tag="a"
                    href="{{ $this->getExportUrl() }}"
                    target="_blank"
                    icon="heroicon-o-printer"
                    size="lg"
                >
                    Ouvrir pour imprimer
                </x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>

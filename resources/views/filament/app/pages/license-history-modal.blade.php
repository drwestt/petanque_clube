<div class="space-y-4">
    @forelse($subscriptions as $subscription)
        <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <div>
                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $subscription->season?->name ?? 'Saison inconnue' }}
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Inscrit le {{ $subscription->created_at->format('d/m/Y') }}
                </p>
            </div>
            <div class="text-right">
                @if($subscription->payment_status === 'paid')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                        Payé
                    </span>
                @elseif($subscription->payment_status === 'partial')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100">
                        Partiel
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                        En attente
                    </span>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center py-8 text-gray-500 dark:text-gray-400">
            Aucun historique de licence trouvé.
        </div>
    @endforelse
</div>

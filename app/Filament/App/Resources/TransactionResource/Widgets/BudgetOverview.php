<?php

namespace App\Filament\App\Resources\TransactionResource\Widgets;

use App\Models\Transaction;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BudgetOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $userId = auth()->id();

        $totalIncome = Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->sum('amount');

        $totalExpense = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->sum('amount');

        $balance = $totalIncome - $totalExpense;

        return [
            Stat::make('Total Entrées', number_format($totalIncome, 2, ',', ' ').' €')
                ->description('Recettes')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->icon('heroicon-o-arrow-up-circle'),

            Stat::make('Total Sorties', number_format($totalExpense, 2, ',', ' ').' €')
                ->description('Dépenses')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger')
                ->icon('heroicon-o-arrow-down-circle'),

            Stat::make('Solde', number_format($balance, 2, ',', ' ').' €')
                ->description($balance >= 0 ? 'Excédent' : 'Déficit')
                ->descriptionIcon($balance >= 0 ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle')
                ->color($balance >= 0 ? 'success' : 'danger')
                ->icon('heroicon-o-calculator'),
        ];
    }
}

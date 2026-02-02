<?php

namespace App\Filament\App\Resources\CompetitionResource\Pages;

use App\Filament\App\Resources\CompetitionResource;
use App\Models\Competition;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCompetitions extends ListRecords
{
    protected static string $resource = CompetitionResource::class;

    protected function getHeaderActions(): array
    {
        // If locked, show upgrade button
        if (CompetitionResource::isLocked()) {
            return [
                Actions\Action::make('upgrade')
                    ->label(__('sport.upgrade_to_unlock'))
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->url(route('filament.app.pages.upgrade')),
            ];
        }

        // Check if max active competitions reached
        $activeCount = Competition::where('user_id', auth()->id())
            ->whereIn('status', ['draft', 'registration', 'in_progress'])
            ->count();

        $canCreate = $activeCount < 2;

        return [
            Actions\Action::make('history')
                ->label(__('sport.competition_history'))
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->url(route('filament.app.resources.competition-histories.index')),
            Actions\CreateAction::make()
                ->disabled(! $canCreate)
                ->tooltip(! $canCreate ? __('sport.max_competitions_reached') : null),
        ];
    }
}

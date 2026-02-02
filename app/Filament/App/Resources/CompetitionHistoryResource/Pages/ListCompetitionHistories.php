<?php

namespace App\Filament\App\Resources\CompetitionHistoryResource\Pages;

use App\Filament\App\Resources\CompetitionHistoryResource;
use App\Filament\App\Resources\CompetitionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCompetitionHistories extends ListRecords
{
    protected static string $resource = CompetitionHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back_to_competitions')
                ->label(__('sport.competitions'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(CompetitionResource::getUrl('index')),
        ];
    }
}

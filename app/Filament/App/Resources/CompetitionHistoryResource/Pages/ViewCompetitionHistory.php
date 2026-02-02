<?php

namespace App\Filament\App\Resources\CompetitionHistoryResource\Pages;

use App\Filament\App\Resources\CompetitionHistoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewCompetitionHistory extends ViewRecord
{
    protected static string $resource = CompetitionHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

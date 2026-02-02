<?php

namespace App\Filament\App\Resources\TeamResource\Pages;

use App\Filament\App\Resources\TeamResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTeams extends ListRecords
{
    protected static string $resource = TeamResource::class;

    protected function getHeaderActions(): array
    {
        if (TeamResource::isLocked()) {
            return [
                Actions\Action::make('upgrade')
                    ->label(__('sport.upgrade_to_unlock'))
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->url(route('filament.app.pages.upgrade')),
            ];
        }

        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}

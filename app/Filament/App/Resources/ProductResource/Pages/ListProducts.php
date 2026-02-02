<?php

namespace App\Filament\App\Resources\ProductResource\Pages;

use App\Filament\App\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        if (ProductResource::isLocked()) {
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
}

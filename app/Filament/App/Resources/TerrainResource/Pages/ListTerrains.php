<?php

namespace App\Filament\App\Resources\TerrainResource\Pages;

use App\Filament\App\Resources\TerrainResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTerrains extends ListRecords
{
    protected static string $resource = TerrainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

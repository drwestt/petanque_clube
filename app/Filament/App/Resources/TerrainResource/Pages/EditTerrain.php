<?php

namespace App\Filament\App\Resources\TerrainResource\Pages;

use App\Filament\App\Resources\TerrainResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTerrain extends EditRecord
{
    protected static string $resource = TerrainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

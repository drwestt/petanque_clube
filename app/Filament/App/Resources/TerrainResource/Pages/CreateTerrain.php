<?php

namespace App\Filament\App\Resources\TerrainResource\Pages;

use App\Filament\App\Resources\TerrainResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTerrain extends CreateRecord
{
    protected static string $resource = TerrainResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

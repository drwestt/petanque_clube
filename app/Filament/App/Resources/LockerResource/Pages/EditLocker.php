<?php

namespace App\Filament\App\Resources\LockerResource\Pages;

use App\Filament\App\Resources\LockerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLocker extends EditRecord
{
    protected static string $resource = LockerResource::class;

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

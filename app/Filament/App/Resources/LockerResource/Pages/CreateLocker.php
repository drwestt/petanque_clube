<?php

namespace App\Filament\App\Resources\LockerResource\Pages;

use App\Enums\Plan;
use App\Filament\App\Resources\LockerResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLocker extends CreateRecord
{
    protected static string $resource = LockerResource::class;

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user->canCreateLocker()) {
            $limits = Plan::freeLimits();
            Notification::make()
                ->title('Limite atteinte')
                ->body("Votre plan gratuit est limité à {$limits['max_lockers']} casiers. Passez au plan Pro pour en créer plus.")
                ->warning()
                ->persistent()
                ->send();

            $this->redirect(LockerResource::getUrl('index'));

            return;
        }

        parent::mount();
    }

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

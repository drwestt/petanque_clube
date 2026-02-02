<?php

namespace App\Filament\App\Resources\SeasonResource\Pages;

use App\Enums\Plan;
use App\Filament\App\Resources\SeasonResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateSeason extends CreateRecord
{
    protected static string $resource = SeasonResource::class;

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user->canCreateSeason()) {
            $limits = Plan::freeLimits();
            Notification::make()
                ->title('Limite atteinte')
                ->body("Votre plan gratuit est limité à {$limits['max_seasons']} saisons. Passez au plan Pro pour en créer plus.")
                ->warning()
                ->persistent()
                ->send();

            $this->redirect(SeasonResource::getUrl('index'));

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

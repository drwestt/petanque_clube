<?php

namespace App\Filament\App\Resources\BoardMemberResource\Pages;

use App\Filament\App\Resources\BoardMemberResource;
use App\Models\BoardMember;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateBoardMember extends CreateRecord
{
    protected static string $resource = BoardMemberResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Vérifier la limite de 3 membres
        $count = BoardMember::where('user_id', auth()->id())->count();
        if ($count >= 3) {
            Notification::make()
                ->title(__('sport.board_member_limit_reached'))
                ->body(__('sport.board_member_limit_message'))
                ->danger()
                ->send();

            $this->halt();
        }

        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

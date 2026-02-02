<?php

namespace App\Filament\App\Resources\BoardMemberResource\Pages;

use App\Filament\App\Resources\BoardMemberResource;
use App\Models\BoardMember;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListBoardMembers extends ListRecords
{
    protected static string $resource = BoardMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('sport.add_board_member'))
                ->visible(function () {
                    // Maximum 3 membres du bureau
                    $count = BoardMember::where('user_id', auth()->id())->count();

                    return $count < 3;
                })
                ->before(function (Actions\CreateAction $action) {
                    $count = BoardMember::where('user_id', auth()->id())->count();
                    if ($count >= 3) {
                        Notification::make()
                            ->title(__('sport.board_member_limit_reached'))
                            ->body(__('sport.board_member_limit_message'))
                            ->warning()
                            ->send();

                        $action->halt();
                    }
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}

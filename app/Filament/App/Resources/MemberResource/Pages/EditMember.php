<?php

namespace App\Filament\App\Resources\MemberResource\Pages;

use App\Filament\App\Resources\MemberResource;
use App\Models\Locker;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Get current locker for this member
        $locker = Locker::where('member_id', $this->record->id)->first();
        $data['locker_id'] = $locker?->id;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Remove locker_id from data as it's not a member field
        unset($data['locker_id']);

        return $data;
    }

    protected function afterSave(): void
    {
        $member = $this->record;
        $newLockerId = $this->data['locker_id'] ?? null;

        // Get current locker
        $currentLocker = Locker::where('member_id', $member->id)->first();
        $currentLockerId = $currentLocker?->id;

        // If locker changed
        if ($newLockerId != $currentLockerId) {
            // Release old locker
            if ($currentLocker) {
                $currentLocker->release();
            }

            // Assign new locker
            if ($newLockerId) {
                $newLocker = Locker::find($newLockerId);
                if ($newLocker && $newLocker->user_id === auth()->id()) {
                    $newLocker->assignTo($member);
                }
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

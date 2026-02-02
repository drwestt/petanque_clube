<?php

namespace App\Filament\App\Resources\MemberResource\Pages;

use App\Enums\Plan;
use App\Filament\App\Resources\MemberResource;
use App\Models\Locker;
use App\Models\Season;
use App\Models\Subscription;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user->canCreateMember()) {
            $limits = Plan::freeLimits();
            Notification::make()
                ->title('Limite atteinte')
                ->body("Votre plan gratuit est limité à {$limits['max_members']} membres. Passez au plan Pro pour en ajouter plus.")
                ->warning()
                ->persistent()
                ->send();

            $this->redirect(MemberResource::getUrl('index'));

            return;
        }

        parent::mount();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        // Remove locker_id from data as it's not a member field
        unset($data['locker_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $member = $this->record;
        $user = auth()->user();

        // Handle locker assignment
        $lockerId = $this->data['locker_id'] ?? null;
        if ($lockerId) {
            $locker = Locker::find($lockerId);
            if ($locker && $locker->user_id === auth()->id()) {
                $locker->assignTo($member);
            }
        }

        // Auto-add member to current season
        $currentSeason = Season::where('user_id', auth()->id())
            ->where('is_current', true)
            ->first();

        if ($currentSeason) {
            // Calculate amount based on member options
            $amount = 0;
            if ($member->is_licensed) {
                $amount += (float) ($user->default_license_price ?? 0);
            }
            if ($member->has_locker) {
                $amount += (float) ($user->default_locker_price ?? 0);
            }
            if ($member->has_member_card) {
                $amount += (float) ($user->default_card_price ?? 0);
            }

            Subscription::create([
                'member_id' => $member->id,
                'season_id' => $currentSeason->id,
                'amount' => $amount,
                'amount_paid' => 0,
                'status' => 'pending',
                'includes_license' => $member->is_licensed,
                'includes_locker' => $member->has_locker,
                'includes_card' => $member->has_member_card,
                'license_number' => $member->license_number,
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

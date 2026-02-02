<?php

namespace App\Filament\App\Resources\TransactionResource\Pages;

use App\Filament\App\Resources\TransactionResource;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    public bool $passwordConfirmed = false;

    protected static int $confirmationTimeout = 900; // 15 minutes

    public function mount(): void
    {
        parent::mount();

        // Vérifier si le mot de passe a été confirmé récemment
        if (! TransactionResource::isLocked()) {
            $this->passwordConfirmed = $this->isPasswordRecentlyConfirmed();
        }
    }

    protected function isPasswordRecentlyConfirmed(): bool
    {
        $confirmedAt = Session::get('budget_password_confirmed_at');

        if (! $confirmedAt) {
            return false;
        }

        return (time() - $confirmedAt) < static::$confirmationTimeout;
    }

    protected function markPasswordAsConfirmed(): void
    {
        Session::put('budget_password_confirmed_at', time());
        $this->passwordConfirmed = true;
    }

    protected function getHeaderActions(): array
    {
        if (TransactionResource::isLocked()) {
            return [
                Actions\Action::make('upgrade')
                    ->label(__('sport.upgrade_to_unlock'))
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->url(route('filament.app.pages.upgrade')),
            ];
        }

        // Si mot de passe non confirmé, afficher le bouton de confirmation
        if (! $this->passwordConfirmed) {
            return [
                Actions\Action::make('confirm_password')
                    ->label(__('sport.confirm_password_to_access'))
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->form([
                        TextInput::make('password')
                            ->label(__('sport.password'))
                            ->password()
                            ->required()
                            ->autocomplete('current-password'),
                    ])
                    ->action(function (array $data) {
                        if (! Hash::check($data['password'], auth()->user()->password)) {
                            Notification::make()
                                ->title(__('sport.invalid_password'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $this->markPasswordAsConfirmed();

                        Notification::make()
                            ->title(__('sport.password_confirmed'))
                            ->success()
                            ->send();
                    })
                    ->modalHeading(__('sport.confirm_password'))
                    ->modalDescription(__('sport.confirm_password_description'))
                    ->modalSubmitActionLabel(__('sport.confirm')),
            ];
        }

        return [
            Actions\CreateAction::make()
                ->label(__('sport.create')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        // Don't show widgets if locked or password not confirmed
        if (TransactionResource::isLocked() || ! $this->passwordConfirmed) {
            return [];
        }

        return [
            TransactionResource\Widgets\BudgetOverview::class,
        ];
    }

    protected function getTableQuery(): ?\Illuminate\Database\Eloquent\Builder
    {
        // Si mot de passe non confirmé, retourner une requête vide
        if (! TransactionResource::isLocked() && ! $this->passwordConfirmed) {
            return TransactionResource::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getTableQuery();
    }
}

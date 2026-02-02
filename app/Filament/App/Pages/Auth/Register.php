<?php

namespace App\Filament\App\Pages\Auth;

use App\Enums\App;
use App\Notifications\CustomVerifyEmail;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Register as BaseRegister;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

class Register extends BaseRegister
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getNameFormComponent(),
                $this->getClubNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getClubNameFormComponent(): Component
    {
        return TextInput::make('club_name')
            ->label('Nom du club')
            ->required()
            ->maxLength(255)
            ->placeholder('Ex: Club de Basketball de Paris');
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Mot de passe')
            ->password()
            ->revealable()
            ->required()
            ->rule(Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols())
            ->validationMessages([
                'min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            ])
            ->helperText('Minimum 8 caractères, avec majuscule, minuscule, chiffre et caractère spécial.')
            ->dehydrateStateUsing(fn ($state) => bcrypt($state))
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('Confirmer le mot de passe')
            ->password()
            ->revealable()
            ->required()
            ->dehydrated(false);
    }

    protected function handleRegistration(array $data): Model
    {
        $data['app'] = App::MY_SPORT_BOOK;

        return $this->getUserModel()::create($data);
    }

    protected function sendEmailVerificationNotification(Model $user): void
    {
        if (! $user instanceof MustVerifyEmail) {
            return;
        }

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $user->notify(new CustomVerifyEmail(App::MY_SPORT_BOOK));
    }
}

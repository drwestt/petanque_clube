<?php

namespace App\Filament\App\Pages\Auth;

use App\Models\BoardMember;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('filament-panels::pages/auth/login.form.email.label'))
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('filament-panels::pages/auth/login.form.password.label'))
            ->hint(filament()->hasPasswordReset() ? new \Illuminate\Support\HtmlString('<a href="'.filament()->getRequestPasswordResetUrl().'" class="text-sm text-primary-600 hover:underline">'.__('filament-panels::pages/auth/login.actions.request_password_reset.label').'</a>') : null)
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required()
            ->extraInputAttributes(['tabindex' => 2]);
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label(__('filament-panels::pages/auth/login.form.remember.label'));
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title(__('filament-panels::pages/auth/login.notifications.throttled.title', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => ceil($exception->secondsUntilAvailable / 60),
                ]))
                ->body(array_key_exists('body', __('filament-panels::pages/auth/login.notifications.throttled') ?: []) ? __('filament-panels::pages/auth/login.notifications.throttled.body', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => ceil($exception->secondsUntilAvailable / 60),
                ]) : null)
                ->danger()
                ->send();

            return null;
        }

        $data = $this->form->getState();
        $email = $data['email'];
        $password = $data['password'];

        // Trouver l'utilisateur par email
        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'data.email' => __('filament-panels::pages/auth/login.messages.failed'),
            ]);
        }

        // Vérifier d'abord si c'est le mot de passe du propriétaire du club
        if (Hash::check($password, $user->password)) {
            // Connexion normale - effacer toute session de membre du bureau
            Session::forget('board_member_id');
            Session::forget('board_member_can_access_budget');
            Session::forget('board_member_role');

            Filament::auth()->login($user, $data['remember'] ?? false);

            session()->regenerate();

            return app(LoginResponse::class);
        }

        // Sinon, vérifier si c'est un membre du bureau
        $boardMember = BoardMember::where('user_id', $user->id)
            ->where('is_active', true)
            ->get()
            ->first(fn ($bm) => Hash::check($password, $bm->password));

        if ($boardMember) {
            // Connexion en tant que membre du bureau
            Session::put('board_member_id', $boardMember->id);
            Session::put('board_member_can_access_budget', $boardMember->can_access_budget);
            Session::put('board_member_role', $boardMember->role);

            // Enregistrer la dernière connexion
            $boardMember->recordLogin();

            Filament::auth()->login($user, $data['remember'] ?? false);

            session()->regenerate();

            Notification::make()
                ->title(__('sport.board_member_login_success'))
                ->body(__('sport.logged_in_as_board_member', ['role' => $boardMember->role_display]))
                ->success()
                ->send();

            return app(LoginResponse::class);
        }

        // Aucune correspondance
        throw ValidationException::withMessages([
            'data.email' => __('filament-panels::pages/auth/login.messages.failed'),
        ]);
    }
}

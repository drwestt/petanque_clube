<?php

namespace App\Filament\App\Pages;

use App\Models\Transaction;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class BudgetExport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-printer';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.app.pages.budget-export';

    public bool $passwordConfirmed = false;

    protected static int $confirmationTimeout = 900; // 15 minutes

    public static function getNavigationLabel(): string
    {
        return __('sport.print_budget');
    }

    public function getTitle(): string
    {
        return __('sport.print_budget');
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Cacher si pas la fonctionnalité OU si membre du bureau sans accès budget
        if (! auth()->user()?->hasFeature('budget_print')) {
            return false;
        }

        if (\App\Models\User::isBoardMemberSession() && ! \App\Models\User::canAccessBudget()) {
            return false;
        }

        return true;
    }

    public ?string $from = null;

    public ?string $until = null;

    public ?string $type = null;

    public function mount(): void
    {
        if (! auth()->user()->hasFeature('budget_print')) {
            Notification::make()
                ->title('Fonctionnalité Pro')
                ->body('L\'impression du budget est réservée au plan Pro.')
                ->warning()
                ->send();

            $this->redirect('/app/upgrade');

            return;
        }

        // Vérifier si membre du bureau sans accès budget
        if (\App\Models\User::isBoardMemberSession() && ! \App\Models\User::canAccessBudget()) {
            Notification::make()
                ->title(__('sport.access_denied'))
                ->body(__('sport.budget_access_restricted'))
                ->danger()
                ->send();

            $this->redirect('/app');

            return;
        }

        // Vérifier si le mot de passe a été confirmé récemment
        $this->passwordConfirmed = $this->isPasswordRecentlyConfirmed();

        $this->form->fill([
            'from' => now()->startOfYear()->format('Y-m-d'),
            'until' => now()->format('Y-m-d'),
        ]);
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
        if (! $this->passwordConfirmed) {
            return [
                Action::make('confirm_password')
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

        return [];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Sélectionner la période')
                    ->schema([
                        Forms\Components\DatePicker::make('from')
                            ->label('Du')
                            ->displayFormat('d/m/Y')
                            ->default(now()->startOfYear()),
                        Forms\Components\DatePicker::make('until')
                            ->label('Au')
                            ->displayFormat('d/m/Y')
                            ->default(now()),
                        Forms\Components\Select::make('type')
                            ->label('Type de transaction')
                            ->options([
                                '' => 'Toutes les transactions',
                                'income' => 'Entrées uniquement',
                                'expense' => 'Sorties uniquement',
                            ])
                            ->default(''),
                    ])
                    ->columns(3),
            ]);
    }

    public function getExportUrl(): string
    {
        $params = [];
        if ($this->from) {
            $params['from'] = $this->from;
        }
        if ($this->until) {
            $params['until'] = $this->until;
        }
        if ($this->type) {
            $params['type'] = $this->type;
        }

        return route('transactions.export', $params);
    }

    public function getPreviewData(): array
    {
        $query = Transaction::where('user_id', auth()->id());

        if ($this->from) {
            $query->whereDate('date', '>=', $this->from);
        }
        if ($this->until) {
            $query->whereDate('date', '<=', $this->until);
        }
        if ($this->type) {
            $query->where('type', $this->type);
        }

        $transactions = $query->get();

        return [
            'count' => $transactions->count(),
            'income' => $transactions->where('type', 'income')->sum('amount'),
            'expense' => $transactions->where('type', 'expense')->sum('amount'),
            'balance' => $transactions->where('type', 'income')->sum('amount') - $transactions->where('type', 'expense')->sum('amount'),
        ];
    }
}

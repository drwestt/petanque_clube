<?php

namespace App\Filament\App\Pages;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Settings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 100;

    protected static string $view = 'filament.app.pages.settings';

    public static function getNavigationLabel(): string
    {
        return __('sport.settings');
    }

    public function getTitle(): string
    {
        return __('sport.club_settings');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $user = auth()->user();

        $this->form->fill([
            'club_name' => $user->club_name,
            'sport_type' => $user->sport_type,
            'terrains_count' => $user->terrains_count ?? 10,
            'default_license_price' => $user->default_license_price ?? 0,
            'default_locker_price' => $user->default_locker_price ?? 0,
            'default_card_price' => $user->default_card_price ?? 0,
            'license_in_budget' => $user->license_in_budget ?? false,
            'locker_in_budget' => $user->locker_in_budget ?? true,
            'card_in_budget' => $user->card_in_budget ?? true,
            'points_per_win' => $user->points_per_win ?? 10,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.club_info'))
                    ->schema([
                        Forms\Components\TextInput::make('club_name')
                            ->label(__('sport.club_name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('sport_type')
                            ->label(__('sport.default_sport'))
                            ->options([
                                'petanque' => __('sport.petanque'),
                                'basketball' => __('sport.basketball'),
                            ])
                            ->required()
                            ->helperText(__('sport.default_sport_helper')),
                        Forms\Components\TextInput::make('terrains_count')
                            ->label(__('sport.terrains_count'))
                            ->numeric()
                            ->default(10)
                            ->minValue(1)
                            ->maxValue(100)
                            ->helperText(__('sport.terrains_count_helper')),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Tarifs et budget')
                    ->description('Configurez les prix et indiquez si ces revenus rentrent dans le budget du club.')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('default_license_price')
                                    ->label('Prix de la licence')
                                    ->numeric()
                                    ->prefix('€')
                                    ->default(0)
                                    ->required(),
                                Forms\Components\TextInput::make('default_locker_price')
                                    ->label('Prix du casier')
                                    ->numeric()
                                    ->prefix('€')
                                    ->default(0)
                                    ->required(),
                                Forms\Components\TextInput::make('default_card_price')
                                    ->label('Prix de la carte membre')
                                    ->numeric()
                                    ->prefix('€')
                                    ->default(0)
                                    ->required(),
                            ]),
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Toggle::make('license_in_budget')
                                    ->label('Licence dans le budget')
                                    ->helperText('Non si reversé à la fédération')
                                    ->default(false),
                                Forms\Components\Toggle::make('locker_in_budget')
                                    ->label('Casier dans le budget')
                                    ->helperText('Revenu pour le club')
                                    ->default(true),
                                Forms\Components\Toggle::make('card_in_budget')
                                    ->label('Carte dans le budget')
                                    ->helperText('Revenu pour le club')
                                    ->default(true),
                            ]),
                    ])
                    ->visible(fn (): bool => auth()->user()->hasFeature('budget_access')),

                Forms\Components\Section::make('Tarifs et budget')
                    ->icon('heroicon-o-lock-closed')
                    ->description('Passez au plan Pro pour accéder à la gestion du budget et configurer les tarifs.')
                    ->schema([
                        Forms\Components\Placeholder::make('upgrade_notice')
                            ->content('Cette fonctionnalité est réservée au plan Pro.')
                            ->extraAttributes(['class' => 'text-warning-600 dark:text-warning-400']),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('upgrade')
                                ->label('Passer au Pro')
                                ->icon('heroicon-o-rocket-launch')
                                ->url('/app/upgrade')
                                ->color('warning'),
                        ]),
                    ])
                    ->visible(fn (): bool => ! auth()->user()->hasFeature('budget_access')),

                Forms\Components\Section::make(__('sport.competition_settings'))
                    ->description(__('sport.competition_settings_description'))
                    ->schema([
                        Forms\Components\TextInput::make('points_per_win')
                            ->label(__('sport.points_per_win'))
                            ->numeric()
                            ->default(10)
                            ->minValue(0)
                            ->maxValue(1000)
                            ->helperText(__('sport.points_per_win_helper')),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $user = auth()->user();
        $user->update($data);

        Notification::make()
            ->title('Paramètres enregistrés')
            ->success()
            ->send();
    }
}

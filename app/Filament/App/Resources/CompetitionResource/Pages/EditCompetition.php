<?php

namespace App\Filament\App\Resources\CompetitionResource\Pages;

use App\Enums\CompetitionStatus;
use App\Filament\App\Resources\CompetitionResource;
use App\Models\CompetitionTemplate;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCompetition extends EditRecord
{
    protected static string $resource = CompetitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('save_as_template')
                ->label(__('sport.save_as_template'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->form([
                    Forms\Components\TextInput::make('template_name')
                        ->label(__('sport.name'))
                        ->default(fn () => $this->record->name)
                        ->required(),
                    Forms\Components\Toggle::make('is_default')
                        ->label(__('sport.is_current'))
                        ->helperText('Utiliser comme modèle par défaut'),
                ])
                ->action(function (array $data) {
                    CompetitionTemplate::create([
                        'user_id' => auth()->id(),
                        'name' => $data['template_name'],
                        'type' => $this->record->type->value,
                        'format' => $this->record->format->value,
                        'registration_fee' => $this->record->registration_fee,
                        'max_teams' => $this->record->max_teams,
                        'description' => $this->record->description,
                        'rules' => $this->record->rules,
                        'location' => $this->record->location,
                        'default_start_time' => $this->record->start_time,
                        'is_default' => $data['is_default'] ?? false,
                    ]);

                    Notification::make()
                        ->title(__('sport.template_saved'))
                        ->success()
                        ->send();
                }),

            Actions\Action::make('start_registration')
                ->label(__('sport.start_registration'))
                ->icon('heroicon-o-clipboard-document-check')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->canStartRegistration())
                ->action(function () {
                    $this->record->startRegistration();
                    Notification::make()
                        ->title(__('sport.registration_started'))
                        ->success()
                        ->send();

                    // Rediriger pour rafraîchir les relation managers
                    return redirect(CompetitionResource::getUrl('edit', ['record' => $this->record]));
                }),

            Actions\Action::make('start_competition')
                ->label(__('sport.start_competition'))
                ->icon('heroicon-o-play')
                ->color('success')
                ->visible(fn () => $this->record->canStartCompetition())
                ->form(fn () => $this->record->format->isMelee() ? [
                    // Option de formation des équipes (uniquement pour les mêlées)
                    Forms\Components\Section::make(__('sport.team_formation_section'))
                        ->description(__('sport.team_formation_section_desc', ['count' => $this->record->participants()->count()]))
                        ->schema([
                            Forms\Components\Radio::make('team_formation')
                                ->label(__('sport.team_formation_mode'))
                                ->options([
                                    'auto' => __('sport.team_formation_auto'),
                                    'manual' => __('sport.team_formation_manual'),
                                ])
                                ->default('auto')
                                ->required()
                                ->live()
                                ->descriptions([
                                    'auto' => __('sport.team_formation_auto_desc'),
                                    'manual' => __('sport.team_formation_manual_desc'),
                                ]),
                        ]),
                    Forms\Components\Radio::make('poules_mode')
                        ->label(__('sport.poules_mode'))
                        ->options([
                            'auto' => __('sport.poules_auto'),
                            'manual' => __('sport.poules_manual'),
                            'none' => __('sport.poules_none'),
                        ])
                        ->default('auto')
                        ->live()
                        ->descriptions([
                            'auto' => __('sport.poules_auto_desc', ['count' => $this->record->suggestedPoulesCount()]),
                            'manual' => __('sport.poules_manual_desc'),
                            'none' => __('sport.poules_none_desc'),
                        ])
                        ->visible(fn (Forms\Get $get) => $get('team_formation') === 'auto'),
                    Forms\Components\TextInput::make('poules_count')
                        ->label(__('sport.poules_count'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(fn () => max(1, (int) ceil($this->record->teams()->count() / 2)))
                        ->default($this->record->suggestedPoulesCount())
                        ->visible(fn (Forms\Get $get) => $get('poules_mode') === 'manual' && $get('team_formation') === 'auto')
                        ->required(fn (Forms\Get $get) => $get('poules_mode') === 'manual'),
                ] : [
                    // Pour les formats non-mêlée, juste les poules
                    Forms\Components\Radio::make('poules_mode')
                        ->label(__('sport.poules_mode'))
                        ->options([
                            'auto' => __('sport.poules_auto'),
                            'manual' => __('sport.poules_manual'),
                            'none' => __('sport.poules_none'),
                        ])
                        ->default('auto')
                        ->live()
                        ->descriptions([
                            'auto' => __('sport.poules_auto_desc', ['count' => $this->record->suggestedPoulesCount()]),
                            'manual' => __('sport.poules_manual_desc'),
                            'none' => __('sport.poules_none_desc'),
                        ]),
                    Forms\Components\TextInput::make('poules_count')
                        ->label(__('sport.poules_count'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(fn () => max(1, (int) ceil($this->record->teams()->count() / 2)))
                        ->default($this->record->suggestedPoulesCount())
                        ->visible(fn (Forms\Get $get) => $get('poules_mode') === 'manual')
                        ->required(fn (Forms\Get $get) => $get('poules_mode') === 'manual'),
                ])
                ->action(function (array $data) {
                    $teamFormation = $data['team_formation'] ?? 'auto';

                    // Pour les mêlées avec formation manuelle
                    if ($this->record->format->isMelee() && $teamFormation === 'manual') {
                        $this->record->startCompetition(null, false);
                        Notification::make()
                            ->title(__('sport.competition_started'))
                            ->body(__('sport.manual_team_formation_enabled'))
                            ->success()
                            ->send();

                        return redirect(CompetitionResource::getUrl('edit', ['record' => $this->record]));
                    }

                    $poulesCount = match ($data['poules_mode'] ?? 'none') {
                        'auto' => $this->record->suggestedPoulesCount(),
                        'manual' => (int) ($data['poules_count'] ?? 1),
                        default => null,
                    };

                    $this->record->startCompetition($poulesCount);

                    if ($poulesCount) {
                        $this->record->generatePoules($poulesCount);
                    }

                    Notification::make()
                        ->title(__('sport.competition_started'))
                        ->success()
                        ->send();

                    return redirect(CompetitionResource::getUrl('edit', ['record' => $this->record]));
                }),

            Actions\Action::make('complete')
                ->label(__('sport.complete_competition'))
                ->icon('heroicon-o-check-circle')
                ->color('info')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->canComplete())
                ->action(function () {
                    $this->record->complete();
                    Notification::make()
                        ->title(__('sport.competition_completed'))
                        ->success()
                        ->send();

                    return redirect(CompetitionResource::getUrl('edit', ['record' => $this->record]));
                }),

            Actions\Action::make('archive')
                ->label(__('sport.archive_competition'))
                ->icon('heroicon-o-archive-box')
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->status === CompetitionStatus::COMPLETED)
                ->action(function () {
                    $this->record->archive();
                    Notification::make()
                        ->title(__('sport.competition_archived'))
                        ->success()
                        ->send();

                    $this->redirect(CompetitionResource::getUrl('index'));
                }),

            Actions\DeleteAction::make()
                ->visible(fn () => $this->record->status === CompetitionStatus::DRAFT),
        ];
    }
}

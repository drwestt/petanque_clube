<?php

namespace App\Filament\App\Resources\CompetitionResource\RelationManagers;

use App\Enums\CompetitionStatus;
use App\Models\CompetitionMatch;
use App\Models\CompetitionTeam;
use App\Models\Terrain;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'matches';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('sport.matches');
    }

    public function form(Form $form): Form
    {
        $competition = $this->getOwnerRecord();

        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('team1_id')
                            ->label(__('sport.team1'))
                            ->options(fn () => $this->getTeamOptions())
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('team2_id', null)),
                        Forms\Components\Select::make('team2_id')
                            ->label(__('sport.team2'))
                            ->options(fn (Forms\Get $get) => $this->getTeamOptions($get('team1_id')))
                            ->required()
                            ->searchable()
                            ->different('team1_id'),
                    ]),
                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\TextInput::make('round')
                            ->label(__('sport.round'))
                            ->numeric()
                            ->required()
                            ->default(1),
                        Forms\Components\TextInput::make('match_number')
                            ->label(__('sport.match_number'))
                            ->numeric()
                            ->required(),
                        Forms\Components\Select::make('phase')
                            ->label(__('sport.phase'))
                            ->options(CompetitionMatch::phases()),
                    ]),
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('terrain_id')
                            ->label(__('sport.terrain'))
                            ->options(fn () => $this->getTerrainOptions())
                            ->placeholder(__('sport.select_terrain'))
                            ->searchable(),
                        Forms\Components\Select::make('status')
                            ->label(__('sport.match_status'))
                            ->options([
                                'pending' => __('sport.match_pending'),
                                'in_progress' => __('sport.match_in_progress'),
                                'completed' => __('sport.match_completed'),
                            ])
                            ->default('pending'),
                    ]),
                Forms\Components\Textarea::make('notes')
                    ->label(__('sport.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Get team options excluding the selected team
     */
    protected function getTeamOptions(?int $excludeTeamId = null): array
    {
        $competition = $this->getOwnerRecord();
        $teams = $competition->teams()->get();

        return $teams
            ->filter(fn ($team) => $excludeTeamId === null || $team->id !== $excludeTeamId)
            ->mapWithKeys(fn ($team) => [
                $team->id => $team->name ?: __('sport.team').' '.$team->team_number,
            ])
            ->toArray();
    }

    /**
     * Get terrain options with occupied status
     */
    protected function getTerrainOptions(): array
    {
        $terrains = Terrain::where('user_id', auth()->id())
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        // Get currently occupied terrains (matches in progress)
        $occupiedTerrainIds = $this->getOwnerRecord()
            ->matches()
            ->where('status', 'in_progress')
            ->whereNotNull('terrain_id')
            ->pluck('terrain_id')
            ->toArray();

        return $terrains->mapWithKeys(function ($terrain) use ($occupiedTerrainIds) {
            $isOccupied = in_array($terrain->id, $occupiedTerrainIds);
            $label = $terrain->display_name;
            if ($isOccupied) {
                $label .= ' ('.__('sport.occupied').')';
            }

            return [$terrain->id => $label];
        })->toArray();
    }

    public function table(Table $table): Table
    {
        $competition = $this->getOwnerRecord();
        $hasPoules = ($competition->poules_count ?? 0) > 0;

        return $table
            ->recordTitleAttribute('display_name')
            ->columns([
                Tables\Columns\TextColumn::make('round')
                    ->label(__('sport.partie'))
                    ->formatStateUsing(fn (int $state): string => __('sport.partie').' '.$state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('phase_display')
                    ->label(__('sport.poule'))
                    ->badge()
                    ->color(fn (CompetitionMatch $record) => match ($record->phase) {
                        'poules' => 'info',
                        '16eme', '8eme' => 'warning',
                        'quart', 'demi' => 'primary',
                        'finale', 'petite_finale' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('team1.display_name')
                    ->label(__('sport.team1'))
                    ->wrap(),
                Tables\Columns\TextColumn::make('team2.display_name')
                    ->label(__('sport.team2'))
                    ->wrap()
                    ->formatStateUsing(fn ($state, CompetitionMatch $record) => $record->team2?->name === 'BYE' ? __('sport.bye') : $state
                    )
                    ->color(fn (CompetitionMatch $record) => $record->team2?->name === 'BYE' ? 'gray' : null),
                Tables\Columns\TextColumn::make('score_display')
                    ->label(__('sport.score'))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('terrainModel.display_name')
                    ->label(__('sport.terrain'))
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('sport.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => __('sport.match_pending'),
                        'in_progress' => __('sport.match_in_progress'),
                        'completed' => __('sport.match_completed'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        default => 'gray',
                    }),
            ])
            ->groups([
                Tables\Grouping\Group::make('round')
                    ->label(__('sport.partie'))
                    ->getTitleFromRecordUsing(fn (CompetitionMatch $record): string => __('sport.partie').' '.$record->round)
                    ->collapsible(),
            ])
            ->defaultGroup('round')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('sport.status'))
                    ->options([
                        'pending' => __('sport.match_pending'),
                        'in_progress' => __('sport.match_in_progress'),
                        'completed' => __('sport.match_completed'),
                    ]),
                Tables\Filters\SelectFilter::make('phase')
                    ->label(__('sport.phase'))
                    ->options(CompetitionMatch::phases()),
                Tables\Filters\SelectFilter::make('poule')
                    ->label(__('sport.poule'))
                    ->options(function () use ($competition) {
                        if (! $competition->poules_count) {
                            return [];
                        }
                        $options = [];
                        for ($i = 1; $i <= $competition->poules_count; $i++) {
                            $options[$i] = __('sport.poule').' '.$i;
                        }

                        return $options;
                    })
                    ->query(function ($query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas('team1', fn ($q) => $q->where('poule_number', $data['value']))
                            ->whereHas('team2', fn ($q) => $q->where('poule_number', $data['value']));
                    })
                    ->visible(fn () => $hasPoules),
            ])
            ->headerActions([
                // Print partie
                Tables\Actions\Action::make('print_partie')
                    ->label(__('sport.print_partie'))
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn () => $competition->matches()->count() > 0)
                    ->form(function () use ($competition) {
                        $rounds = CompetitionMatch::where('competition_id', $competition->id)
                            ->select('round')
                            ->distinct()
                            ->orderBy('round')
                            ->pluck('round')
                            ->toArray();
                        $options = [];
                        foreach ($rounds as $round) {
                            $options[$round] = __('sport.partie').' '.$round;
                        }

                        return [
                            Forms\Components\Select::make('partie')
                                ->label(__('sport.select_partie'))
                                ->options($options)
                                ->required(),
                        ];
                    })
                    ->action(function (array $data) use ($competition) {
                        return redirect()->route('competition.print-partie', [
                            'competition' => $competition->id,
                            'partie' => $data['partie'],
                        ]);
                    }),

                // Print poule
                Tables\Actions\Action::make('print_poule')
                    ->label(__('sport.print_poule'))
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn () => $competition->poules_count > 0)
                    ->form(function () use ($competition) {
                        $options = [];
                        for ($i = 1; $i <= $competition->poules_count; $i++) {
                            $options[$i] = __('sport.poule').' '.$i;
                        }

                        return [
                            Forms\Components\Select::make('poule')
                                ->label(__('sport.select_poule'))
                                ->options($options)
                                ->required(),
                        ];
                    })
                    ->action(function (array $data) use ($competition) {
                        return redirect()->route('competition.print-poule', [
                            'competition' => $competition->id,
                            'poule' => $data['poule'],
                        ]);
                    }),

                // Generate all vs all matches
                Tables\Actions\Action::make('generate_matches')
                    ->label('Go')
                    ->icon('heroicon-o-sparkles')
                    ->color('success')
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->form([
                        Forms\Components\Radio::make('mode')
                            ->label(__('sport.match_generation_mode'))
                            ->options([
                                'all_vs_all' => __('sport.all_vs_all'),
                                'elimination' => __('sport.elimination'),
                            ])
                            ->default('all_vs_all')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        if ($data['mode'] === 'all_vs_all') {
                            $this->generateAllVsAllMatches();
                        } else {
                            $this->generateEliminationMatches();
                        }
                        Notification::make()
                            ->title(__('sport.matches_generated'))
                            ->success()
                            ->send();
                    }),

                // Generate matches by poules (auto)
                Tables\Actions\Action::make('generate_poules_auto')
                    ->label(__('sport.generate_poules_auto'))
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->form(function () use ($competition) {
                        $terrains = Terrain::where('user_id', auth()->id())
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->get();
                        $hasTerrains = $terrains->count() > 0;

                        return [
                            Forms\Components\TextInput::make('poules_count')
                                ->label(__('sport.poules_count'))
                                ->numeric()
                                ->required()
                                ->default(fn () => $competition->suggestedPoulesCount())
                                ->minValue(1)
                                ->maxValue(fn () => max(1, (int) ceil($competition->teams()->count() / 2)))
                                ->helperText(__('sport.poules_auto_desc', ['count' => $competition->suggestedPoulesCount()])),
                            Forms\Components\TextInput::make('matches_per_team')
                                ->label(__('sport.matches_per_team'))
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->helperText(__('sport.matches_per_team_helper')),
                            Forms\Components\Toggle::make('auto_assign_terrains')
                                ->label(__('sport.auto_assign_terrains'))
                                ->helperText($hasTerrains
                                    ? __('sport.auto_assign_terrains_helper', ['count' => $terrains->count()])
                                    : __('sport.no_terrains_configured'))
                                ->default(false)
                                ->visible($hasTerrains),
                        ];
                    })
                    ->action(function (array $data) use ($competition) {
                        $competition->generatePoules((int) $data['poules_count']);
                        // Rafraîchir le modèle pour obtenir les données à jour
                        $competition->refresh();
                        $this->generateMatchesByPoules((int) $data['matches_per_team']);

                        // Assigner automatiquement les terrains si demandé
                        if ($data['auto_assign_terrains'] ?? false) {
                            $this->autoAssignTerrains($competition);
                        }

                        Notification::make()
                            ->title(__('sport.matches_generated'))
                            ->success()
                            ->send();
                    }),

                // Generate matches by poules (manual)
                Tables\Actions\Action::make('generate_poules_manual')
                    ->label(__('sport.generate_poules_manual'))
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->form(function () use ($competition) {
                        $teams = $competition->teams()->get();
                        $teamOptions = $teams->mapWithKeys(fn ($t) => [$t->id => $t->display_name])->toArray();
                        $maxPoules = max(1, (int) ceil($teams->count() / 2));

                        // Generate fields for each poule dynamically
                        $pouleFields = [];
                        for ($i = 1; $i <= $maxPoules; $i++) {
                            $currentPoule = $i;
                            $pouleFields[] = Forms\Components\Select::make("poule_{$i}")
                                ->label(__('sport.poule')." {$i}")
                                ->options(function (Forms\Get $get) use ($teamOptions, $maxPoules, $currentPoule) {
                                    // Get all selected teams from other poules
                                    $selectedInOtherPoules = [];
                                    for ($j = 1; $j <= $maxPoules; $j++) {
                                        if ($j !== $currentPoule) {
                                            $selected = $get("poule_{$j}") ?? [];
                                            if (is_array($selected)) {
                                                $selectedInOtherPoules = array_merge($selectedInOtherPoules, $selected);
                                            }
                                        }
                                    }

                                    // Filter out already selected teams
                                    return array_filter($teamOptions, fn ($label, $id) => ! in_array($id, $selectedInOtherPoules), ARRAY_FILTER_USE_BOTH);
                                })
                                ->multiple()
                                ->searchable()
                                ->live()
                                ->visible(fn (Forms\Get $get) => (int) ($get('poules_count') ?? 2) >= $currentPoule);
                        }

                        // Récupérer les terrains disponibles
                        $terrains = Terrain::where('user_id', auth()->id())
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->get();
                        $hasTerrains = $terrains->count() > 0;

                        return [
                            Forms\Components\TextInput::make('poules_count')
                                ->label(__('sport.poules_count'))
                                ->numeric()
                                ->required()
                                ->default(2)
                                ->minValue(1)
                                ->maxValue($maxPoules)
                                ->live(),
                            Forms\Components\TextInput::make('matches_per_team')
                                ->label(__('sport.matches_per_team'))
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->helperText(__('sport.matches_per_team_helper')),
                            Forms\Components\Toggle::make('auto_assign_terrains')
                                ->label(__('sport.auto_assign_terrains'))
                                ->helperText($hasTerrains
                                    ? __('sport.auto_assign_terrains_helper', ['count' => $terrains->count()])
                                    : __('sport.no_terrains_configured'))
                                ->default(false)
                                ->visible($hasTerrains),
                            Forms\Components\Section::make(__('sport.poules'))
                                ->schema($pouleFields)
                                ->columns(2),
                        ];
                    })
                    ->action(function (array $data) use ($competition) {
                        $poulesCount = (int) $data['poules_count'];
                        $totalTeams = $competition->teams()->count();

                        // Reset all teams' poule_number
                        $competition->teams()->update(['poule_number' => null]);

                        // Collect all assigned teams to check for duplicates
                        $assignedTeams = [];

                        // Assign teams to poules manually
                        for ($i = 1; $i <= $poulesCount; $i++) {
                            $teamIds = $data["poule_{$i}"] ?? [];
                            foreach ($teamIds as $teamId) {
                                if (in_array($teamId, $assignedTeams)) {
                                    Notification::make()
                                        ->title(__('sport.team_already_assigned'))
                                        ->danger()
                                        ->send();

                                    return;
                                }
                                $assignedTeams[] = $teamId;
                                CompetitionTeam::where('id', $teamId)->update(['poule_number' => $i]);
                            }
                        }

                        // Vérifier que toutes les équipes sont assignées
                        if (count($assignedTeams) < $totalTeams) {
                            $unassignedCount = $totalTeams - count($assignedTeams);
                            Notification::make()
                                ->title(__('sport.teams_not_assigned', ['count' => $unassignedCount]))
                                ->warning()
                                ->send();
                        }

                        $competition->update(['poules_count' => $poulesCount]);

                        // Rafraîchir le modèle pour obtenir les données à jour
                        $competition->refresh();

                        $this->generateMatchesByPoules((int) ($data['matches_per_team'] ?? 0));

                        // Assigner automatiquement les terrains si demandé
                        if ($data['auto_assign_terrains'] ?? false) {
                            $this->autoAssignTerrains($competition);
                        }

                        Notification::make()
                            ->title(__('sport.matches_generated'))
                            ->success()
                            ->send();
                    }),

                // Advance to next phase - winners from last fully completed round advance
                Tables\Actions\Action::make('next_phase')
                    ->label(__('sport.next_phase'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->visible(function () use ($competition) {
                        if ($competition->status !== CompetitionStatus::IN_PROGRESS) {
                            return false;
                        }
                        // Find the last round that is fully completed (no pending matches)
                        $lastFullyCompletedRound = $this->getLastFullyCompletedRound($competition);

                        return $lastFullyCompletedRound !== null;
                    })
                    ->form(function () use ($competition) {
                        // Get the last fully completed round
                        $lastRound = $this->getLastFullyCompletedRound($competition);

                        // Get current phase of the last round
                        $currentPhase = $competition->matches()
                            ->where('round', $lastRound)
                            ->value('phase') ?? 'poules';

                        // Get winners from the last round only (excluding BYE team)
                        $winnerIds = $competition->matches()
                            ->where('status', 'completed')
                            ->where('round', $lastRound)
                            ->whereNotNull('winner_team_id')
                            ->pluck('winner_team_id')
                            ->unique();

                        $winners = CompetitionTeam::whereIn('id', $winnerIds)
                            ->whereRaw("COALESCE(name, '') != 'BYE'")
                            ->get()
                            ->sortByDesc(fn ($t) => [$t->wins, $t->points_for - $t->points_against]);

                        $winnersCount = $winners->count();
                        $calculatedPhase = $this->calculateNextPhase($winnersCount);
                        $phaseName = CompetitionMatch::phases()[$calculatedPhase] ?? $calculatedPhase;
                        $currentPhaseName = CompetitionMatch::phases()[$currentPhase] ?? $currentPhase;
                        $hasOdd = $winnersCount % 2 !== 0;

                        $winnersList = $winners->map(fn ($t) => $t->display_name)->join(', ');

                        $info = __('sport.qualified_teams_count', ['count' => $winnersCount]).' → '.$phaseName;
                        if ($hasOdd && $winnersCount > 1) {
                            $info .= ' ('.__('sport.one_team_bye').')';
                        }

                        return [
                            Forms\Components\Placeholder::make('current_state')
                                ->label(__('sport.current_state'))
                                ->content(__('sport.partie').' '.$lastRound.' ('.$currentPhaseName.') - '.__('sport.completed')),
                            Forms\Components\Placeholder::make('winners_info')
                                ->label(__('sport.winners'))
                                ->content($winnersList ?: __('sport.no_winners')),
                            Forms\Components\Placeholder::make('phase_info')
                                ->label(__('sport.next_round'))
                                ->content(__('sport.partie').' '.($lastRound + 1).' - '.$info),
                            Forms\Components\Select::make('phase')
                                ->label(__('sport.phase'))
                                ->options(CompetitionMatch::phases())
                                ->default($calculatedPhase)
                                ->required(),
                            Forms\Components\Toggle::make('auto_assign_terrains')
                                ->label(__('sport.auto_assign_terrains'))
                                ->default(false)
                                ->visible(fn () => Terrain::where('user_id', auth()->id())->where('is_active', true)->count() > 0),
                        ];
                    })
                    ->action(function (array $data) use ($competition) {
                        // Get the last fully completed round
                        $lastRound = $this->getLastFullyCompletedRound($competition);

                        if ($lastRound === null) {
                            Notification::make()
                                ->title(__('sport.no_completed_round'))
                                ->danger()
                                ->send();

                            return;
                        }

                        // Get winners from the last round only (excluding BYE team)
                        $winnerIds = $competition->matches()
                            ->where('status', 'completed')
                            ->where('round', $lastRound)
                            ->whereNotNull('winner_team_id')
                            ->pluck('winner_team_id')
                            ->unique();

                        $qualifiedTeams = CompetitionTeam::whereIn('id', $winnerIds)
                            ->whereRaw("COALESCE(name, '') != 'BYE'")
                            ->get()
                            ->sortByDesc(fn ($t) => [$t->wins, $t->points_for - $t->points_against]);

                        if ($qualifiedTeams->isEmpty()) {
                            Notification::make()
                                ->title(__('sport.no_teams_qualified'))
                                ->danger()
                                ->send();

                            return;
                        }

                        // Generate elimination matches for winners (handles bye internally)
                        $byeTeam = $this->generateEliminationMatchesForTeams($qualifiedTeams->values()->all(), $data['phase']);

                        // Assign terrains if requested
                        if ($data['auto_assign_terrains'] ?? false) {
                            $this->autoAssignTerrains($competition);
                        }

                        $message = __('sport.phase_matches_generated');
                        if ($byeTeam) {
                            $message .= ' - '.__('sport.team_has_bye', ['team' => $byeTeam->display_name]);
                        }

                        Notification::make()
                            ->title($message)
                            ->success()
                            ->send();
                    }),

                Tables\Actions\CreateAction::make()
                    ->label(__('sport.create'))
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->mutateFormDataUsing(function (array $data): array {
                        $maxNumber = $this->getOwnerRecord()->matches()
                            ->where('round', $data['round'])
                            ->max('match_number') ?? 0;
                        $data['match_number'] = $maxNumber + 1;

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('assign_terrain')
                    ->label(__('sport.assign_terrain'))
                    ->icon('heroicon-o-map-pin')
                    ->color('info')
                    ->visible(fn (CompetitionMatch $record) => ! $record->is_completed
                        && $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->form(fn (CompetitionMatch $record) => [
                        Forms\Components\Select::make('terrain_id')
                            ->label(__('sport.terrain'))
                            ->options($this->getTerrainOptions())
                            ->default($record->terrain_id)
                            ->required()
                            ->searchable()
                            ->helperText(fn () => empty($this->getTerrainOptions()) ? __('sport.no_terrains_configured') : null),
                    ])
                    ->action(function (CompetitionMatch $record, array $data) {
                        $record->update([
                            'terrain_id' => $data['terrain_id'],
                            'terrain' => Terrain::find($data['terrain_id'])?->display_name,
                        ]);
                        Notification::make()
                            ->title(__('sport.terrain_assigned'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('enter_score')
                    ->label(__('sport.enter_score'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (CompetitionMatch $record) => ! $record->is_completed
                        && $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->form([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('team1_score')
                                    ->label(fn (CompetitionMatch $record) => $record->team1->display_name)
                                    ->numeric()
                                    ->required()
                                    ->minValue(0)
                                    ->default(fn (CompetitionMatch $record) => $record->team1_score)
                                    ->live(),
                                Forms\Components\TextInput::make('team2_score')
                                    ->label(fn (CompetitionMatch $record) => $record->team2->display_name)
                                    ->numeric()
                                    ->required()
                                    ->minValue(0)
                                    ->default(fn (CompetitionMatch $record) => $record->team2_score)
                                    ->live(),
                            ]),
                        Forms\Components\Radio::make('winner_selection')
                            ->label(__('sport.select_winner'))
                            ->options(fn (CompetitionMatch $record) => [
                                'team1' => $record->team1->display_name,
                                'team2' => $record->team2->display_name,
                            ])
                            ->default(fn (Forms\Get $get, CompetitionMatch $record) => ($get('team1_score') ?? 0) > ($get('team2_score') ?? 0) ? 'team1' :
                                (($get('team2_score') ?? 0) > ($get('team1_score') ?? 0) ? 'team2' : null)
                            )
                            ->inline()
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (CompetitionMatch $record, array $data) {
                        $team1Score = (int) $data['team1_score'];
                        $team2Score = (int) $data['team2_score'];
                        $winnerSelection = $data['winner_selection'];

                        // Validation : le score du gagnant doit être supérieur à celui du perdant
                        if ($winnerSelection === 'team1' && $team1Score <= $team2Score) {
                            Notification::make()
                                ->title(__('sport.winner_score_must_be_higher'))
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($winnerSelection === 'team2' && $team2Score <= $team1Score) {
                            Notification::make()
                                ->title(__('sport.winner_score_must_be_higher'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $winnerId = $winnerSelection === 'team1' ? $record->team1_id : $record->team2_id;
                        $record->completeWithWinner(
                            $team1Score,
                            $team2Score,
                            $winnerId
                        );
                        Notification::make()
                            ->title(__('sport.score_recorded'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('reset_score')
                    ->label(__('sport.reset_score'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CompetitionMatch $record) => $record->is_completed
                        && $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->action(function (CompetitionMatch $record) {
                        $record->resetScore();
                        Notification::make()
                            ->title(__('sport.score_reset'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (CompetitionMatch $record) => ! $record->is_completed
                        && $competition->status === CompetitionStatus::IN_PROGRESS),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS),
            ])
            ->defaultSort('round')
            ->defaultSort('match_number')
            ->defaultPaginationPageOption(25);
    }

    /**
     * Get available terrains (not occupied)
     */
    protected function getAvailableTerrainOptions(): array
    {
        $terrains = Terrain::where('user_id', auth()->id())
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $occupiedTerrainIds = $this->getOwnerRecord()
            ->matches()
            ->where('status', 'in_progress')
            ->whereNotNull('terrain_id')
            ->pluck('terrain_id')
            ->toArray();

        return $terrains
            ->reject(fn ($terrain) => in_array($terrain->id, $occupiedTerrainIds))
            ->mapWithKeys(fn ($terrain) => [$terrain->id => $terrain->display_name])
            ->toArray();
    }

    /**
     * Generate all vs all matches
     */
    protected function generateAllVsAllMatches(): void
    {
        $competition = $this->getOwnerRecord();
        $teams = $competition->teams()->get();

        if ($teams->count() < 2) {
            return;
        }

        $matchNumber = 1;
        $round = 1;

        for ($i = 0; $i < $teams->count(); $i++) {
            for ($j = $i + 1; $j < $teams->count(); $j++) {
                // Skip if same team (should never happen but safety check)
                if ($teams[$i]->id === $teams[$j]->id) {
                    continue;
                }

                $competition->matches()->create([
                    'team1_id' => $teams[$i]->id,
                    'team2_id' => $teams[$j]->id,
                    'round' => $round,
                    'match_number' => $matchNumber,
                    'phase' => 'poules',
                    'status' => 'pending',
                ]);

                $matchNumber++;

                if ($matchNumber % max(1, intval($teams->count() / 2)) === 0) {
                    $round++;
                }
            }
        }
    }

    /**
     * Generate elimination matches
     */
    protected function generateEliminationMatches(): void
    {
        $competition = $this->getOwnerRecord();
        $teams = $competition->teams()->get()->shuffle();

        $byeTeam = $this->generateEliminationMatchesForTeams($teams->all(), $this->determinePhase($teams->count()));

        if ($byeTeam) {
            Notification::make()
                ->title(__('sport.team_has_bye', ['team' => $byeTeam->display_name]))
                ->info()
                ->send();
        }
    }

    /**
     * Generate elimination matches for specific teams
     * Returns the bye team if there's an odd number of teams
     */
    protected function generateEliminationMatchesForTeams(array $teams, string $phase): ?CompetitionTeam
    {
        $competition = $this->getOwnerRecord();
        // Match number is per phase
        $matchNumber = $competition->matches()->where('phase', $phase)->max('match_number') ?? 0;
        // Round (Partie) is global - continues from previous phases
        $round = $competition->matches()->max('round') ?? 0;
        $round++;

        $teamCount = count($teams);
        $byeTeam = null;

        // Handle odd number of teams - best ranked team gets a bye
        if ($teamCount % 2 !== 0 && $teamCount > 1) {
            // Sort teams by ranking (wins, then point difference)
            usort($teams, function ($a, $b) {
                $aScore = [$a->wins ?? 0, ($a->points_for ?? 0) - ($a->points_against ?? 0)];
                $bScore = [$b->wins ?? 0, ($b->points_for ?? 0) - ($b->points_against ?? 0)];

                return $bScore <=> $aScore; // Descending
            });

            // Best team gets bye (removed from matchmaking, advances automatically)
            $byeTeam = array_shift($teams);
            $teamCount = count($teams);

            // Get or create phantom "Bye" team for this competition
            $byeOpponent = $this->getOrCreateByeTeam($competition);

            // Create a "bye match" - team vs phantom, already won
            $matchNumber++;
            $competition->matches()->create([
                'team1_id' => $byeTeam->id,
                'team2_id' => $byeOpponent->id,
                'round' => $round,
                'match_number' => $matchNumber,
                'phase' => $phase,
                'status' => 'completed',
                'winner_team_id' => $byeTeam->id,
                'team1_score' => 0,
                'team2_score' => 0,
                'notes' => __('sport.bye_match'),
            ]);
        }

        // Pair remaining teams for matches
        for ($i = 0; $i < $teamCount - 1; $i += 2) {
            if (! isset($teams[$i + 1])) {
                break;
            }

            // Safety check - don't create match against self
            if ($teams[$i]->id === $teams[$i + 1]->id) {
                continue;
            }

            $matchNumber++;
            $competition->matches()->create([
                'team1_id' => $teams[$i]->id,
                'team2_id' => $teams[$i + 1]->id,
                'round' => $round,
                'match_number' => $matchNumber,
                'phase' => $phase,
                'status' => 'pending',
            ]);
        }

        return $byeTeam;
    }

    /**
     * Calculate the next phase based on number of qualified teams
     */
    protected function calculateNextPhase(int $teamCount): string
    {
        return match (true) {
            $teamCount > 32 => '32eme',
            $teamCount > 16 => '16eme',
            $teamCount > 8 => '8eme',
            $teamCount > 4 => 'quart',
            $teamCount > 2 => 'demi',
            $teamCount >= 1 => 'finale',
            default => 'finale',
        };
    }

    /**
     * Get the next phase after a given phase
     */
    protected function getNextPhaseAfter(string $phase): ?string
    {
        $phases = ['32eme', '16eme', '8eme', 'quart', 'demi', 'finale'];
        $currentIndex = array_search($phase, $phases);

        if ($currentIndex === false || $currentIndex >= count($phases) - 1) {
            return null;
        }

        return $phases[$currentIndex + 1];
    }

    /**
     * Get the last round where ALL matches are completed (no pending matches)
     */
    protected function getLastFullyCompletedRound($competition): ?int
    {
        // Get all rounds that have matches (using fresh query to avoid default sorts)
        $rounds = CompetitionMatch::where('competition_id', $competition->id)
            ->select('round')
            ->distinct()
            ->orderBy('round', 'desc')
            ->pluck('round');

        foreach ($rounds as $round) {
            $totalMatches = $competition->matches()->where('round', $round)->count();
            $completedMatches = $competition->matches()
                ->where('round', $round)
                ->where('status', 'completed')
                ->count();

            // If all matches in this round are completed, this is our last fully completed round
            if ($totalMatches > 0 && $totalMatches === $completedMatches) {
                // Also check there are no pending matches in later rounds
                $pendingInLaterRounds = $competition->matches()
                    ->where('round', '>', $round)
                    ->where('status', '!=', 'completed')
                    ->count();

                if ($pendingInLaterRounds === 0) {
                    return $round;
                }
            }
        }

        return null;
    }

    /**
     * Get or create a phantom "Bye" team for bye matches
     */
    protected function getOrCreateByeTeam($competition): CompetitionTeam
    {
        // Check if bye team already exists for this competition
        $byeTeam = $competition->teams()->where('name', 'BYE')->first();

        if (! $byeTeam) {
            // Create phantom bye team
            $maxTeamNumber = $competition->teams()->max('team_number') ?? 0;
            $byeTeam = $competition->teams()->create([
                'name' => 'BYE',
                'team_number' => $maxTeamNumber + 1,
                'is_eliminated' => true, // Always eliminated
            ]);
        }

        return $byeTeam;
    }

    /**
     * Generate matches by poules using round-robin scheduling
     * Each team plays only once per "Partie" (round)
     */
    protected function generateMatchesByPoules(int $matchesPerTeam = 0): void
    {
        $competition = $this->getOwnerRecord();
        $teamsByPoule = $competition->getTeamsByPoule();

        // Generate round-robin schedule for each poule
        $scheduleByPoule = [];

        foreach ($teamsByPoule as $pouleNumber => $teams) {
            $teamIds = array_values(array_map(fn ($t) => $t->id, $teams));
            $scheduleByPoule[$pouleNumber] = $this->generateRoundRobinSchedule($teamIds, $pouleNumber, $matchesPerTeam);
        }

        // Find the maximum number of rounds across all poules
        $maxRounds = 0;
        foreach ($scheduleByPoule as $schedule) {
            $maxRounds = max($maxRounds, count($schedule));
        }

        // Create matches organized by Partie (round)
        $matchNumber = 1;

        for ($round = 0; $round < $maxRounds; $round++) {
            foreach ($scheduleByPoule as $pouleNumber => $schedule) {
                if (isset($schedule[$round])) {
                    foreach ($schedule[$round] as $match) {
                        $competition->matches()->create([
                            'team1_id' => $match['team1_id'],
                            'team2_id' => $match['team2_id'],
                            'round' => $round + 1, // Partie 1, 2, 3...
                            'match_number' => $matchNumber,
                            'phase' => 'poules',
                            'poule_number' => $pouleNumber,
                            'status' => 'pending',
                        ]);
                        $matchNumber++;
                    }
                }
            }
        }
    }

    /**
     * Generate round-robin schedule for a list of teams
     * Returns array of rounds, each containing matches where no team plays twice
     */
    protected function generateRoundRobinSchedule(array $teamIds, int $pouleNumber, int $matchesPerTeam = 0): array
    {
        $n = count($teamIds);

        if ($n < 2) {
            return [];
        }

        // If odd number of teams, add a "bye" (null)
        if ($n % 2 !== 0) {
            $teamIds[] = null;
            $n++;
        }

        $rounds = [];
        $numRounds = $n - 1;
        $matchesPerRound = $n / 2;

        // Track matches per team if limit is set
        $teamMatchCount = array_fill_keys(array_filter($teamIds), 0);

        // Circle method for round-robin scheduling
        // Fix the first team, rotate the rest
        $fixed = $teamIds[0];
        $rotating = array_slice($teamIds, 1);

        for ($round = 0; $round < $numRounds; $round++) {
            $roundMatches = [];

            // First match: fixed team vs first of rotating
            if ($fixed !== null && $rotating[0] !== null) {
                $team1 = $fixed;
                $team2 = $rotating[0];

                // Check match limit
                $canAdd = true;
                if ($matchesPerTeam > 0) {
                    if ($teamMatchCount[$team1] >= $matchesPerTeam || $teamMatchCount[$team2] >= $matchesPerTeam) {
                        $canAdd = false;
                    }
                }

                if ($canAdd) {
                    $roundMatches[] = [
                        'team1_id' => $team1,
                        'team2_id' => $team2,
                        'poule_number' => $pouleNumber,
                    ];
                    if ($matchesPerTeam > 0) {
                        $teamMatchCount[$team1]++;
                        $teamMatchCount[$team2]++;
                    }
                }
            }

            // Remaining matches: pair from opposite ends
            for ($i = 1; $i < $matchesPerRound; $i++) {
                $team1 = $rotating[$i];
                $team2 = $rotating[$n - 1 - $i];

                if ($team1 !== null && $team2 !== null) {
                    // Check match limit
                    $canAdd = true;
                    if ($matchesPerTeam > 0) {
                        if ($teamMatchCount[$team1] >= $matchesPerTeam || $teamMatchCount[$team2] >= $matchesPerTeam) {
                            $canAdd = false;
                        }
                    }

                    if ($canAdd) {
                        $roundMatches[] = [
                            'team1_id' => $team1,
                            'team2_id' => $team2,
                            'poule_number' => $pouleNumber,
                        ];
                        if ($matchesPerTeam > 0) {
                            $teamMatchCount[$team1]++;
                            $teamMatchCount[$team2]++;
                        }
                    }
                }
            }

            if (! empty($roundMatches)) {
                $rounds[] = $roundMatches;
            }

            // Rotate: move last element to position 1
            $last = array_pop($rotating);
            array_splice($rotating, 0, 0, [$last]);
        }

        return $rounds;
    }

    /**
     * Determine phase based on team count
     */
    protected function determinePhase(int $teamCount): string
    {
        return match (true) {
            $teamCount > 16 => '32eme',
            $teamCount > 8 => '16eme',
            $teamCount > 4 => '8eme',
            $teamCount > 2 => 'quart',
            $teamCount === 2 => 'finale',
            default => 'finale',
        };
    }

    /**
     * Auto-assign terrains to matches
     * Each terrain can only be used once per round (partie)
     */
    protected function autoAssignTerrains($competition): void
    {
        // Récupérer les terrains disponibles
        $terrains = Terrain::where('user_id', auth()->id())
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if ($terrains->isEmpty()) {
            return;
        }

        $terrainIds = $terrains->pluck('id')->toArray();
        $terrainNames = $terrains->pluck('display_name', 'id')->toArray();

        // Récupérer les matchs groupés par partie (round)
        $matchesByRound = $competition->matches()
            ->where('status', 'pending')
            ->orderBy('round')
            ->orderBy('match_number')
            ->get()
            ->groupBy('round');

        foreach ($matchesByRound as $round => $matches) {
            $terrainIndex = 0;

            foreach ($matches as $match) {
                // Assigner le terrain suivant disponible (rotation circulaire)
                $terrainId = $terrainIds[$terrainIndex % count($terrainIds)];

                $match->update([
                    'terrain_id' => $terrainId,
                    'terrain' => $terrainNames[$terrainId] ?? null,
                ]);

                $terrainIndex++;
            }
        }
    }
}

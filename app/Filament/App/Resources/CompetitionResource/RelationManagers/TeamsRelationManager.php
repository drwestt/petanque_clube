<?php

namespace App\Filament\App\Resources\CompetitionResource\RelationManagers;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamMember;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TeamsRelationManager extends RelationManager
{
    protected static string $relationship = 'teams';

    /**
     * Pour les mêlées: afficher quand il y a des équipes (générées auto ou manuellement)
     * Pour les formats "choisi": toujours afficher
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (! $ownerRecord instanceof Competition) {
            return false;
        }

        // Pour les formats "choisi", toujours afficher
        if (! $ownerRecord->format->isMelee()) {
            return true;
        }

        // Pour les mêlées, afficher quand il y a des équipes ou quand la compétition est en cours/terminée
        return $ownerRecord->teams()->count() > 0
            || in_array($ownerRecord->status, [
                CompetitionStatus::IN_PROGRESS,
                CompetitionStatus::COMPLETED,
            ]);
    }

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        $count = $ownerRecord instanceof Competition ? $ownerRecord->teams()->count() : 0;

        return __('sport.teams').' ('.$count.')';
    }

    public function form(Form $form): Form
    {
        $competition = $this->getOwnerRecord();
        $isOpen = $competition->type->value === 'open';
        $teamSize = $competition->format->teamSize();

        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('sport.team_name'))
                    ->maxLength(255)
                    ->helperText(__('sport.team_name').' ('.__('sport.optional').') - '.__('sport.captain_name_auto'))
                    ->live(),

                Forms\Components\Repeater::make('members')
                    ->label(__('sport.team_members'))
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('member_id')
                            ->label(__('sport.select_member'))
                            ->placeholder(__('sport.select_member_or_external'))
                            ->options(function (Forms\Get $get, ?Model $record, Forms\Components\Select $component) use ($competition, $teamSize) {
                                // Get members already in other teams of this competition
                                $currentTeamId = $record?->competition_team_id;
                                $membersInOtherTeams = CompetitionTeamMember::whereHas('team', function ($query) use ($competition, $currentTeamId) {
                                    $query->where('competition_id', $competition->id);
                                    if ($currentTeamId) {
                                        $query->where('id', '!=', $currentTeamId);
                                    }
                                })
                                    ->whereNotNull('member_id')
                                    ->pluck('member_id')
                                    ->toArray();

                                // Déterminer le genre requis pour les compétitions mixtes
                                $requiredGender = null;
                                if ($competition->format->isMixte()) {
                                    // Récupérer les membres déjà sélectionnés dans le repeater
                                    $allMembers = $get('../../members') ?? [];

                                    // Trouver l'index actuel
                                    $statePath = $component->getStatePath();
                                    preg_match('/members\.([^.]+)\.member_id/', $statePath, $matches);
                                    $currentKey = $matches[1] ?? null;

                                    // Compter les genres déjà sélectionnés
                                    $maleCount = 0;
                                    $femaleCount = 0;

                                    foreach ($allMembers as $key => $memberData) {
                                        if ($key === $currentKey) {
                                            continue;
                                        }

                                        $gender = null;
                                        if (! empty($memberData['member_id'])) {
                                            $m = Member::find($memberData['member_id']);
                                            $gender = $m?->gender;
                                        } elseif (! empty($memberData['external_gender'])) {
                                            $gender = $memberData['external_gender'];
                                        }

                                        if ($gender === 'male') {
                                            $maleCount++;
                                        } elseif ($gender === 'female') {
                                            $femaleCount++;
                                        }
                                    }

                                    // Doublette mixte: 1H + 1F
                                    if ($teamSize === 2) {
                                        if ($maleCount >= 1) {
                                            $requiredGender = 'female';
                                        } elseif ($femaleCount >= 1) {
                                            $requiredGender = 'male';
                                        }
                                    }
                                    // Triplette mixte: 2H + 1F
                                    elseif ($teamSize === 3) {
                                        if ($femaleCount >= 1) {
                                            $requiredGender = 'male';
                                        } elseif ($maleCount >= 2) {
                                            $requiredGender = 'female';
                                        }
                                    }
                                }

                                $query = Member::where('user_id', auth()->id())
                                    ->where('is_active', true)
                                    ->whereNotIn('id', $membersInOtherTeams);

                                if ($requiredGender) {
                                    $query->where('gender', $requiredGender);
                                }

                                return $query->get()
                                    ->mapWithKeys(fn ($m) => [
                                        $m->id => $m->full_name.' ('.($m->rating ?? 0).' pts)'.($m->gender ? ' - '.($m->gender === 'male' ? '♂' : '♀') : ''),
                                    ]);
                            })
                            ->searchable()
                            ->preload()
                            ->live()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->helperText(function (Forms\Get $get, Forms\Components\Select $component) use ($competition, $teamSize) {
                                if (! $competition->format->isMixte()) {
                                    return null;
                                }

                                // Récupérer les membres déjà sélectionnés
                                $allMembers = $get('../../members') ?? [];
                                $statePath = $component->getStatePath();
                                preg_match('/members\.([^.]+)\.member_id/', $statePath, $matches);
                                $currentKey = $matches[1] ?? null;

                                $maleCount = 0;
                                $femaleCount = 0;

                                foreach ($allMembers as $key => $memberData) {
                                    if ($key === $currentKey) {
                                        continue;
                                    }

                                    $gender = null;
                                    if (! empty($memberData['member_id'])) {
                                        $m = Member::find($memberData['member_id']);
                                        $gender = $m?->gender;
                                    } elseif (! empty($memberData['external_gender'])) {
                                        $gender = $memberData['external_gender'];
                                    }

                                    if ($gender === 'male') {
                                        $maleCount++;
                                    } elseif ($gender === 'female') {
                                        $femaleCount++;
                                    }
                                }

                                if ($teamSize === 2) {
                                    if ($maleCount >= 1) {
                                        return __('sport.need_female');
                                    }
                                    if ($femaleCount >= 1) {
                                        return __('sport.need_male');
                                    }
                                } elseif ($teamSize === 3) {
                                    if ($femaleCount >= 1) {
                                        return __('sport.need_male');
                                    }
                                    if ($maleCount >= 2) {
                                        return __('sport.need_female');
                                    }
                                }

                                return null;
                            })
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state) {
                                if ($state) {
                                    $member = Member::find($state);
                                    if ($member) {
                                        $set('external_first_name', null);
                                        $set('external_last_name', null);
                                        $set('external_gender', null);
                                        $set('external_rating', null);
                                        $set('external_position', null);
                                    }
                                }
                            }),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('external_first_name')
                                    ->label(__('sport.first_name'))
                                    ->required(fn (Forms\Get $get) => ! $get('member_id'))
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id')),
                                Forms\Components\TextInput::make('external_last_name')
                                    ->label(__('sport.last_name'))
                                    ->required(fn (Forms\Get $get) => ! $get('member_id'))
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id')),
                            ]),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('external_gender')
                                    ->label(__('sport.gender'))
                                    ->options([
                                        'male' => __('sport.male'),
                                        'female' => __('sport.female'),
                                    ])
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id') && $competition->format->isMixte()),
                                Forms\Components\TextInput::make('external_rating')
                                    ->label(__('sport.rating'))
                                    ->numeric()
                                    ->default(0)
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id')),
                                Forms\Components\Toggle::make('is_captain')
                                    ->label(__('sport.is_captain'))
                                    ->default(false)
                                    ->live(debounce: 300)
                                    ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?bool $state, Forms\Components\Toggle $component) {
                                        if ($state === true) {
                                            // Uncheck other captains - get all members and uncheck is_captain for others
                                            $members = $get('../../members');
                                            if (is_array($members)) {
                                                // Extract current item key from component's state path
                                                $statePath = $component->getStatePath();
                                                preg_match('/members\.([^.]+)\.is_captain/', $statePath, $matches);
                                                $currentKey = $matches[1] ?? null;

                                                foreach ($members as $key => $member) {
                                                    if ($key !== $currentKey && ($member['is_captain'] ?? false)) {
                                                        $set("../../members.{$key}.is_captain", false);
                                                    }
                                                }
                                            }

                                            // Always set team name to captain's name
                                            $memberId = $get('member_id');
                                            $externalFirstName = $get('external_first_name');
                                            $externalLastName = $get('external_last_name');

                                            if ($memberId) {
                                                $member = Member::find($memberId);
                                                if ($member) {
                                                    $set('../../name', $member->full_name);
                                                }
                                            } elseif ($externalFirstName || $externalLastName) {
                                                $set('../../name', trim($externalFirstName.' '.$externalLastName));
                                            }
                                        }
                                    }),
                            ]),
                    ])
                    ->defaultItems($teamSize)
                    ->minItems($teamSize)
                    ->maxItems($teamSize)
                    ->columnSpanFull(),

                Forms\Components\Section::make(__('sport.payment'))
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Toggle::make('has_paid')
                                    ->label(__('sport.paid'))
                                    ->default(false)
                                    ->live(),
                                Forms\Components\TextInput::make('amount_paid')
                                    ->label(__('sport.amount_paid'))
                                    ->numeric()
                                    ->prefix('€')
                                    ->default(fn () => $competition->registration_fee * $teamSize)
                                    ->helperText(fn () => __('sport.fee_per_player', ['fee' => $competition->registration_fee, 'players' => $teamSize])),
                                Forms\Components\Select::make('payment_method')
                                    ->label(__('sport.payment_method'))
                                    ->options(CompetitionTeam::paymentMethods())
                                    ->default('cash'),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('display_name')
            ->columns([
                Tables\Columns\TextColumn::make('team_number')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('poule_number')
                    ->label(__('sport.poule'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?int $state) => $state ? __('sport.poule').' '.$state : '-')
                    ->sortable()
                    ->visible(fn () => $this->getOwnerRecord()->poules_count > 0),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('sport.team_name'))
                    ->searchable(['name'])
                    ->wrap(),
                Tables\Columns\TextColumn::make('total_rating')
                    ->label(__('sport.rating'))
                    ->sortable(query: function ($query, $direction) {
                        return $query->withSum('members as total_rating', 'external_rating')
                            ->orderBy('total_rating', $direction);
                    }),
                Tables\Columns\IconColumn::make('has_paid')
                    ->label(__('sport.paid'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('amount_paid')
                    ->label(__('sport.amount'))
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('members_count')
                    ->label(__('sport.team_members'))
                    ->counts('members')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('wins')
                    ->label(__('sport.wins'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('losses')
                    ->label(__('sport.losses'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('points_difference')
                    ->label(__('sport.points_difference'))
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderByRaw("(points_for - points_against) {$direction}");
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('has_paid')
                    ->label(__('sport.paid')),
                Tables\Filters\SelectFilter::make('poule_number')
                    ->label(__('sport.poule'))
                    ->options(function () {
                        $poulesCount = $this->getOwnerRecord()->poules_count ?? 0;
                        if ($poulesCount < 1) {
                            return [];
                        }
                        $options = [];
                        for ($i = 1; $i <= $poulesCount; $i++) {
                            $options[$i] = __('sport.poule').' '.$i;
                        }

                        return $options;
                    })
                    ->visible(fn () => ($this->getOwnerRecord()->poules_count ?? 0) > 0),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label(__('sport.add_team'))
                    ->visible(fn () => $this->getOwnerRecord()->status === CompetitionStatus::REGISTRATION)
                    ->mutateFormDataUsing(function (array $data): array {
                        $maxNumber = $this->getOwnerRecord()->teams()->max('team_number') ?? 0;
                        $data['team_number'] = $maxNumber + 1;

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('record_payment')
                    ->label(__('sport.record_payment'))
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (CompetitionTeam $record) => ! $record->has_paid)
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label(__('sport.amount'))
                            ->numeric()
                            ->prefix('€')
                            ->required()
                            ->default(fn (CompetitionTeam $record) => $record->remaining_fee),
                        Forms\Components\Select::make('method')
                            ->label(__('sport.payment_method'))
                            ->options(CompetitionTeam::paymentMethods())
                            ->default('cash')
                            ->required(),
                    ])
                    ->action(function (CompetitionTeam $record, array $data) {
                        $record->recordPayment($data['amount'], $data['method']);
                        Notification::make()
                            ->title(__('sport.payment_recorded'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => in_array($this->getOwnerRecord()->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => in_array($this->getOwnerRecord()->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => in_array($this->getOwnerRecord()->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
            ])
            ->defaultSort('team_number');
    }
}

<?php

namespace App\Filament\App\Resources\CompetitionResource\RelationManagers;

use App\Enums\CompetitionStatus;
use App\Filament\App\Resources\CompetitionResource;
use App\Models\Competition;
use App\Models\CompetitionParticipant;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Gestion des inscriptions individuelles pour les compétitions en mode mêlée.
 * Les participants s'inscrivent seuls, puis les équipes sont formées automatiquement.
 */
class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    /**
     * Afficher uniquement pour les compétitions en mode mêlée
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (! $ownerRecord instanceof Competition) {
            return false;
        }

        return $ownerRecord->format->isMelee();
    }

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        $count = $ownerRecord instanceof Competition ? $ownerRecord->participants()->count() : 0;

        return __('sport.participants').' ('.$count.')';
    }

    public function form(Form $form): Form
    {
        $competition = $this->getOwnerRecord();
        $isOpen = $competition->type->value === 'open';
        $isMixte = $competition->format->isMixte();

        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.participant_info'))
                    ->schema([
                        Forms\Components\Select::make('member_id')
                            ->label(__('sport.select_member'))
                            ->placeholder(__('sport.select_member_or_external'))
                            ->options(function () use ($competition) {
                                // Exclure les membres déjà inscrits
                                $registeredMemberIds = $competition->participants()
                                    ->whereNotNull('member_id')
                                    ->pluck('member_id')
                                    ->toArray();

                                return Member::where('user_id', auth()->id())
                                    ->where('is_active', true)
                                    ->whereNotIn('id', $registeredMemberIds)
                                    ->get()
                                    ->mapWithKeys(fn ($m) => [
                                        $m->id => $m->full_name.' ('.($m->rating ?? 0).' pts)'.($m->gender ? ' - '.($m->gender === 'male' ? '♂' : '♀') : ''),
                                    ]);
                            })
                            ->searchable()
                            ->preload()
                            ->live()
                            ->helperText($isOpen ? __('sport.member_or_fill_below') : null)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                if ($state) {
                                    $member = Member::find($state);
                                    if ($member) {
                                        $set('external_first_name', null);
                                        $set('external_last_name', null);
                                        $set('external_gender', $member->gender);
                                        $set('external_rating', $member->rating ?? 0);
                                        $set('external_position', $member->position);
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
                                    ->required(fn (Forms\Get $get) => $isMixte && ! $get('member_id'))
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id') && $isMixte)
                                    ->helperText($isMixte ? __('sport.gender_required_mixte') : null),
                                Forms\Components\TextInput::make('external_rating')
                                    ->label(__('sport.rating'))
                                    ->numeric()
                                    ->default(0)
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id')),
                                Forms\Components\Select::make('external_position')
                                    ->label(__('sport.position'))
                                    ->options(Member::getPositions())
                                    ->visible(fn (Forms\Get $get) => ! $get('member_id')),
                            ]),
                    ]),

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
                                    ->default(fn () => $competition->registration_fee)
                                    ->helperText(fn () => __('sport.fee_per_participant', ['fee' => $competition->registration_fee])),
                                Forms\Components\Select::make('payment_method')
                                    ->label(__('sport.payment_method'))
                                    ->options([
                                        'cash' => __('sport.cash'),
                                        'card' => __('sport.card'),
                                        'transfer' => __('sport.transfer'),
                                        'check' => __('sport.check'),
                                    ])
                                    ->default('cash'),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        $competition = $this->getOwnerRecord();
        $isMixte = $competition->format->isMixte();

        return $table
            ->recordTitleAttribute('display_name')
            ->columns([
                Tables\Columns\TextColumn::make('row_number')
                    ->label('#')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('sport.participant'))
                    ->searchable(['external_first_name', 'external_last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('gender')
                    ->label(__('sport.gender'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'male' ? __('sport.male') : ($state === 'female' ? __('sport.female') : '-'))
                    ->color(fn (?string $state) => $state === 'male' ? 'info' : ($state === 'female' ? 'danger' : 'gray'))
                    ->visible($isMixte),
                Tables\Columns\TextColumn::make('rating')
                    ->label(__('sport.rating'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('position')
                    ->label(__('sport.position'))
                    ->formatStateUsing(fn (?string $state) => $state ? __('sport.position_'.$state) : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('has_paid')
                    ->label(__('sport.paid'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('amount_paid')
                    ->label(__('sport.amount'))
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('assignedTeam.display_name')
                    ->label(__('sport.assigned_team'))
                    ->placeholder('-')
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('assigned')
                    ->label(__('sport.assignment_status'))
                    ->placeholder(__('sport.all'))
                    ->trueLabel(__('sport.assigned'))
                    ->falseLabel(__('sport.unassigned'))
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('assigned_team_id'),
                        false: fn ($query) => $query->whereNull('assigned_team_id'),
                    )
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS),
                Tables\Filters\TernaryFilter::make('has_paid')
                    ->label(__('sport.paid')),
                Tables\Filters\SelectFilter::make('gender')
                    ->label(__('sport.gender'))
                    ->options([
                        'male' => __('sport.male'),
                        'female' => __('sport.female'),
                    ])
                    ->visible($isMixte)
                    ->query(function ($query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->where(function ($q) use ($data) {
                            $q->whereHas('member', fn ($m) => $m->where('gender', $data['value']))
                                ->orWhere('external_gender', $data['value']);
                        });
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label(__('sport.add_participant'))
                    ->visible(fn () => $competition->status === CompetitionStatus::REGISTRATION),
                Tables\Actions\Action::make('auto_generate_teams')
                    ->label(__('sport.auto_generate_teams'))
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.auto_generate_teams'))
                    ->modalDescription(__('sport.auto_generate_teams_confirm'))
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS
                        && $competition->participants()->whereNull('assigned_team_id')->count() >= $competition->team_size)
                    ->action(function () use ($competition) {
                        $competition->generateMeleeTeams();

                        Notification::make()
                            ->title(__('sport.teams_generated'))
                            ->success()
                            ->send();

                        // Rediriger pour rafraîchir les relation managers
                        return redirect(CompetitionResource::getUrl('edit', ['record' => $competition]));
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('record_payment')
                    ->label(__('sport.record_payment'))
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (CompetitionParticipant $record) => ! $record->has_paid)
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label(__('sport.amount'))
                            ->numeric()
                            ->prefix('€')
                            ->required()
                            ->default(fn (CompetitionParticipant $record) => $competition->registration_fee - $record->amount_paid),
                        Forms\Components\Select::make('method')
                            ->label(__('sport.payment_method'))
                            ->options([
                                'cash' => __('sport.cash'),
                                'card' => __('sport.card'),
                                'transfer' => __('sport.transfer'),
                                'check' => __('sport.check'),
                            ])
                            ->default('cash')
                            ->required(),
                    ])
                    ->action(function (CompetitionParticipant $record, array $data) {
                        $newAmount = $record->amount_paid + $data['amount'];
                        $record->update([
                            'amount_paid' => $newAmount,
                            'has_paid' => $newAmount >= $this->getOwnerRecord()->registration_fee,
                            'payment_method' => $data['method'],
                        ]);
                        Notification::make()
                            ->title(__('sport.payment_recorded'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => in_array($competition->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => in_array($competition->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('create_team')
                    ->label(__('sport.create_team_from_selection'))
                    ->icon('heroicon-o-user-group')
                    ->color('success')
                    ->visible(fn () => $competition->status === CompetitionStatus::IN_PROGRESS)
                    ->deselectRecordsAfterCompletion()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) use ($competition) {
                        $teamSize = $competition->team_size;

                        // Vérifier le nombre de participants sélectionnés
                        if ($records->count() !== $teamSize) {
                            Notification::make()
                                ->title(__('sport.invalid_team_size'))
                                ->body(__('sport.select_exactly_n_participants', ['count' => $teamSize]))
                                ->danger()
                                ->send();

                            return;
                        }

                        // Vérifier qu'aucun participant n'est déjà assigné
                        $alreadyAssigned = $records->filter(fn ($p) => $p->assigned_team_id !== null);
                        if ($alreadyAssigned->isNotEmpty()) {
                            Notification::make()
                                ->title(__('sport.participants_already_assigned'))
                                ->danger()
                                ->send();

                            return;
                        }

                        // Vérifier la composition mixte si nécessaire
                        if ($competition->format->isMixte()) {
                            $males = $records->filter(fn ($p) => $p->gender === 'male')->count();
                            $females = $records->filter(fn ($p) => $p->gender === 'female')->count();

                            if ($teamSize === 3 && ($males !== 2 || $females !== 1)) {
                                Notification::make()
                                    ->title(__('sport.invalid_mixte_composition'))
                                    ->body(__('sport.triplette_mixte_requires'))
                                    ->danger()
                                    ->send();

                                return;
                            }

                            if ($teamSize === 2 && ($males !== 1 || $females !== 1)) {
                                Notification::make()
                                    ->title(__('sport.invalid_mixte_composition'))
                                    ->body(__('sport.doublette_mixte_requires'))
                                    ->danger()
                                    ->send();

                                return;
                            }
                        }

                        // Créer l'équipe
                        $maxNumber = $competition->teams()->max('team_number') ?? 0;
                        $totalPaid = $records->sum('amount_paid');
                        $allPaid = $records->every(fn ($p) => $p->has_paid);

                        $team = $competition->teams()->create([
                            'team_number' => $maxNumber + 1,
                            'has_paid' => $allPaid,
                            'amount_paid' => $totalPaid,
                        ]);

                        // Ajouter les membres et mettre à jour les participants
                        foreach ($records as $index => $participant) {
                            $team->members()->create([
                                'member_id' => $participant->member_id,
                                'external_first_name' => $participant->external_first_name,
                                'external_last_name' => $participant->external_last_name,
                                'external_position' => $participant->external_position,
                                'external_rating' => $participant->external_rating,
                                'external_gender' => $participant->external_gender,
                                'is_captain' => $index === 0,
                            ]);

                            $participant->update(['assigned_team_id' => $team->id]);
                        }

                        Notification::make()
                            ->title(__('sport.team_created'))
                            ->body(__('sport.team_n_created', ['number' => $team->team_number]))
                            ->success()
                            ->send();

                        // Rediriger pour rafraîchir les relation managers
                        return redirect(CompetitionResource::getUrl('edit', ['record' => $competition]));
                    }),
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => in_array($competition->status, [
                        CompetitionStatus::DRAFT,
                        CompetitionStatus::REGISTRATION,
                    ])),
            ])
            ->defaultSort('created_at', 'desc')
            ->checkIfRecordIsSelectableUsing(
                fn (CompetitionParticipant $record): bool => $record->assigned_team_id === null
            );
    }
}

<?php

namespace App\Filament\App\Resources;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\CompetitionType;
use App\Filament\App\Resources\CompetitionResource\Pages;
use App\Filament\App\Resources\CompetitionResource\RelationManagers;
use App\Models\Competition;
use App\Models\CompetitionTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompetitionResource extends Resource
{
    protected static ?string $model = Competition::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?int $navigationSort = 0;

    public static function isLocked(): bool
    {
        return ! auth()->user()?->hasFeature('competitions_access');
    }

    public static function getNavigationLabel(): string
    {
        $label = __('sport.competitions');

        return static::isLocked() ? $label.' 🔒' : $label;
    }

    public static function getModelLabel(): string
    {
        return __('sport.competition');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.competitions');
    }

    public static function getNavigationBadge(): ?string
    {
        if (static::isLocked()) {
            return 'PRO';
        }

        $count = static::getEloquentQuery()
            ->whereIn('status', [CompetitionStatus::REGISTRATION, CompetitionStatus::IN_PROGRESS])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isLocked() ? 'warning' : 'success';
    }

    public static function form(Form $form): Form
    {
        $maxTeams = auth()->user()?->getMaxTeamsForCompetition() ?? 20;
        $terrainsCount = auth()->user()?->terrains_count ?? 10;

        return $form
            ->schema([
                // Template selection (only on create)
                Forms\Components\Section::make(__('sport.use_template'))
                    ->schema([
                        Forms\Components\Select::make('template_id')
                            ->label(__('sport.template'))
                            ->placeholder(__('sport.no_templates'))
                            ->options(function () {
                                return CompetitionTemplate::where('user_id', auth()->id())
                                    ->pluck('name', 'id');
                            })
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                if ($state) {
                                    $template = CompetitionTemplate::find($state);
                                    if ($template) {
                                        $set('name', $template->name);
                                        $set('type', $template->type);
                                        $set('format', $template->format);
                                        $set('registration_fee', $template->registration_fee);
                                        $set('max_teams', $template->max_teams);
                                        $set('description', $template->description);
                                        $set('rules', $template->rules);
                                        $set('location', $template->location);
                                        $set('start_time', $template->default_start_time);
                                    }
                                }
                            }),
                    ])
                    ->hidden(fn (?Competition $record) => $record !== null)
                    ->collapsed(),

                Forms\Components\Tabs::make(__('sport.competition'))
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('sport.competition_info'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->label(__('sport.competition_name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\DatePicker::make('date')
                                            ->label(__('sport.date'))
                                            ->displayFormat('d/m/Y')
                                            ->default(now()),
                                        Forms\Components\Select::make('type')
                                            ->label(__('sport.competition_type'))
                                            ->options([
                                                'open' => __('sport.competition_type_open'),
                                                'members_only' => __('sport.competition_type_members'),
                                            ])
                                            ->required()
                                            ->default('open')
                                            ->live(),
                                        Forms\Components\Select::make('format')
                                            ->label(__('sport.competition_format'))
                                            ->options([
                                                'tete_a_tete' => __('sport.format_tete_a_tete'),
                                                'doublette_choisi' => __('sport.format_doublette_choisi'),
                                                'doublette_melee' => __('sport.format_doublette_melee'),
                                                'doublette_mixte_choisi' => __('sport.format_doublette_mixte_choisi'),
                                                'doublette_mixte_melee' => __('sport.format_doublette_mixte_melee'),
                                                'triplette_choisi' => __('sport.format_triplette_choisi'),
                                                'triplette_melee' => __('sport.format_triplette_melee'),
                                                'triplette_mixte_choisi' => __('sport.format_triplette_mixte_choisi'),
                                                'triplette_mixte_melee' => __('sport.format_triplette_mixte_melee'),
                                            ])
                                            ->required()
                                            ->default('doublette_melee')
                                            ->live()
                                            ->helperText(fn (Forms\Get $get): string => str_contains($get('format') ?? '', 'melee')
                                                ? __('sport.teams_will_be_balanced')
                                                : ''),
                                        Forms\Components\TimePicker::make('start_time')
                                            ->label(__('sport.start_time'))
                                            ->displayFormat('H:i')
                                            ->seconds(false),
                                        Forms\Components\TextInput::make('location')
                                            ->label(__('sport.location'))
                                            ->maxLength(255),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.competition_settings'))
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('registration_fee')
                                            ->label(__('sport.registration_fee'))
                                            ->numeric()
                                            ->prefix('€')
                                            ->default(0)
                                            ->minValue(0),
                                        Forms\Components\TextInput::make('max_teams')
                                            ->label(__('sport.max_teams'))
                                            ->numeric()
                                            ->minValue(2)
                                            ->maxValue($maxTeams)
                                            ->default($maxTeams)
                                            ->helperText(__('sport.max_teams_calculated', [
                                                'count' => $maxTeams,
                                                'terrains' => $terrainsCount,
                                            ])),
                                    ]),
                                Forms\Components\Textarea::make('description')
                                    ->label(__('sport.description'))
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('rules')
                                    ->label(__('sport.competition_rules'))
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label(__('sport.date'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('format')
                    ->label(__('sport.format'))
                    ->formatStateUsing(fn (CompetitionFormat $state): string => $state->shortLabel()),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('sport.status'))
                    ->badge()
                    ->formatStateUsing(fn (CompetitionStatus $state): string => match ($state) {
                        CompetitionStatus::DRAFT => __('sport.status_draft'),
                        CompetitionStatus::REGISTRATION => __('sport.status_registration'),
                        CompetitionStatus::IN_PROGRESS => __('sport.status_in_progress'),
                        CompetitionStatus::COMPLETED => __('sport.status_completed'),
                    })
                    ->color(fn (CompetitionStatus $state): string => match ($state) {
                        CompetitionStatus::DRAFT => 'gray',
                        CompetitionStatus::REGISTRATION => 'warning',
                        CompetitionStatus::IN_PROGRESS => 'success',
                        CompetitionStatus::COMPLETED => 'info',
                    }),
                Tables\Columns\TextColumn::make('teams_count')
                    ->label(__('sport.teams'))
                    ->counts('teams')
                    ->sortable(),
                Tables\Columns\TextColumn::make('registration_fee')
                    ->label(__('sport.fee'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_collected')
                    ->label(__('sport.collected'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('sport.type'))
                    ->badge()
                    ->formatStateUsing(fn (CompetitionType $state): string => match ($state) {
                        CompetitionType::OPEN => __('sport.open'),
                        CompetitionType::MEMBERS_ONLY => __('sport.members'),
                    })
                    ->color(fn (CompetitionType $state): string => match ($state) {
                        CompetitionType::OPEN => 'success',
                        CompetitionType::MEMBERS_ONLY => 'info',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('sport.competition_status'))
                    ->options([
                        'draft' => __('sport.status_draft'),
                        'registration' => __('sport.status_registration'),
                        'in_progress' => __('sport.status_in_progress'),
                        'completed' => __('sport.status_completed'),
                    ]),
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('sport.competition_type'))
                    ->options([
                        'open' => __('sport.competition_type_open'),
                        'members_only' => __('sport.competition_type_members'),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('start_registration')
                    ->label(__('sport.start_registration'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Competition $record): bool => ! static::isLocked() && $record->canStartRegistration())
                    ->action(function (Competition $record) {
                        $record->startRegistration();

                        // Rediriger vers la page d'édition pour rafraîchir les relation managers
                        return redirect(CompetitionResource::getUrl('edit', ['record' => $record]));
                    }),
                Tables\Actions\Action::make('start_competition')
                    ->label(__('sport.start_competition'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (Competition $record): bool => ! static::isLocked() && $record->canStartCompetition())
                    ->form(fn (Competition $record) => [
                        // Option de formation des équipes (uniquement pour les mêlées)
                        Forms\Components\Section::make(__('sport.team_formation_section'))
                            ->description(__('sport.team_formation_section_desc', ['count' => $record->participants()->count()]))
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
                            ])
                            ->visible(fn () => $record->format->isMelee()),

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
                                'auto' => __('sport.poules_auto_desc', ['count' => $record->suggestedPoulesCount()]),
                                'manual' => __('sport.poules_manual_desc'),
                                'none' => __('sport.poules_none_desc'),
                            ])
                            ->visible(fn (Forms\Get $get) => ! $record->format->isMelee() || $get('team_formation') === 'auto'),
                        Forms\Components\TextInput::make('poules_count')
                            ->label(__('sport.poules_count'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(fn () => max(1, (int) ceil($record->teams()->count() / 2)))
                            ->default($record->suggestedPoulesCount())
                            ->visible(fn (Forms\Get $get) => $get('poules_mode') === 'manual' && (! $record->format->isMelee() || $get('team_formation') === 'auto'))
                            ->required(fn (Forms\Get $get) => $get('poules_mode') === 'manual'),
                    ])
                    ->action(function (Competition $record, array $data) {
                        $teamFormation = $data['team_formation'] ?? 'auto';

                        // Pour les mêlées avec formation manuelle, passer en mode "formation d'équipes"
                        if ($record->format->isMelee() && $teamFormation === 'manual') {
                            $record->startCompetition(null, false); // false = ne pas générer les équipes auto

                            return redirect(CompetitionResource::getUrl('edit', ['record' => $record]));
                        }

                        $poulesCount = match ($data['poules_mode'] ?? 'none') {
                            'auto' => $record->suggestedPoulesCount(),
                            'manual' => (int) ($data['poules_count'] ?? 1),
                            default => null,
                        };

                        $record->startCompetition($poulesCount);

                        if ($poulesCount) {
                            $record->generatePoules($poulesCount);
                        }

                        // Rediriger vers la page d'édition pour rafraîchir les relation managers
                        return redirect(CompetitionResource::getUrl('edit', ['record' => $record]));
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => ! static::isLocked()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Competition $record): bool => ! static::isLocked() && $record->status === CompetitionStatus::DRAFT),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->emptyStateHeading(static::isLocked() ? __('sport.feature_locked') : __('sport.no_results'))
            ->emptyStateDescription(static::isLocked() ? __('sport.upgrade_to_unlock') : null)
            ->emptyStateIcon(static::isLocked() ? 'heroicon-o-lock-closed' : 'heroicon-o-trophy')
            ->defaultSort('date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ParticipantsRelationManager::class,
            RelationManagers\TeamsRelationManager::class,
            RelationManagers\MatchesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompetitions::route('/'),
            'create' => Pages\CreateCompetition::route('/create'),
            'edit' => Pages\EditCompetition::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

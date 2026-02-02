<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TeamResource\Pages;
use App\Models\Member;
use App\Models\Team;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeamResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = -1; // Above competitions

    public static function isLocked(): bool
    {
        return ! auth()->user()?->hasFeature('teams_access');
    }

    public static function getNavigationLabel(): string
    {
        $label = __('sport.teams_permanent');

        return static::isLocked() ? $label.' 🔒' : $label;
    }

    public static function getNavigationBadge(): ?string
    {
        return static::isLocked() ? 'PRO' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isLocked() ? 'warning' : null;
    }

    public static function getModelLabel(): string
    {
        return __('sport.team');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.teams_permanent');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.team_info'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('sport.team_name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('format')
                            ->label(__('sport.competition_format'))
                            ->options(Team::formatOptions())
                            ->placeholder(__('sport.custom_format'))
                            ->live()
                            ->helperText(__('sport.format_optional_helper')),
                        Forms\Components\Textarea::make('description')
                            ->label(__('sport.description'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('sport.active'))
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(__('sport.team_members'))
                    ->schema([
                        Forms\Components\Repeater::make('teamMembers')
                            ->label('')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('member_id')
                                    ->label(__('sport.member'))
                                    ->options(function () {
                                        return Member::where('user_id', auth()->id())
                                            ->where('is_active', true)
                                            ->get()
                                            ->mapWithKeys(fn ($m) => [$m->id => $m->full_name.' ('.($m->rating ?? 0).' pts)']);
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Toggle::make('is_captain')
                                    ->label(__('sport.is_captain'))
                                    ->default(false),
                            ])
                            ->columns(2)
                            ->defaultItems(fn (Forms\Get $get): int => match ($get('format')) {
                                'tete_a_tete' => 1,
                                'doublette' => 2,
                                'triplette' => 3,
                                default => 1,
                            })
                            ->minItems(1)
                            ->maxItems(20)
                            ->columnSpanFull()
                            ->addActionLabel(__('sport.add_member')),
                    ]),

                Forms\Components\Section::make(__('sport.team_stats'))
                    ->schema([
                        Forms\Components\TextInput::make('games_played')
                            ->label(__('sport.games_played'))
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                        Forms\Components\TextInput::make('games_won')
                            ->label(__('sport.games_won'))
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                        Forms\Components\TextInput::make('games_lost')
                            ->label(__('sport.games_lost'))
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                        Forms\Components\TextInput::make('rating')
                            ->label(__('sport.rating'))
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                    ])
                    ->columns(4)
                    ->hidden(fn (?Team $record) => ! $record),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.team_name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('format')
                    ->label(__('sport.competition_format'))
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'tete_a_tete' => __('sport.format_tete_a_tete'),
                        'doublette' => __('sport.format_doublette_choisi'),
                        'triplette' => __('sport.format_triplette_choisi'),
                        null, '' => __('sport.custom_format'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'tete_a_tete' => 'info',
                        'doublette' => 'success',
                        'triplette' => 'warning',
                        null, '' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('members_count')
                    ->label(__('sport.team_members'))
                    ->counts('members')
                    ->suffix(' '.__('sport.players'))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('games_played')
                    ->label(__('sport.games_played'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('games_won')
                    ->label(__('sport.wins'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('games_lost')
                    ->label(__('sport.losses'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('win_rate')
                    ->label(__('sport.win_rate'))
                    ->suffix('%')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw("CASE WHEN games_played > 0 THEN (games_won * 100.0 / games_played) ELSE 0 END {$direction}");
                    })
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('rating')
                    ->label(__('sport.rating'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('sport.active'))
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('format')
                    ->label(__('sport.competition_format'))
                    ->options(Team::formatOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('sport.active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn () => ! static::isLocked()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->emptyStateHeading(static::isLocked() ? __('sport.feature_locked') : __('sport.no_results'))
            ->emptyStateDescription(static::isLocked() ? __('sport.upgrade_to_unlock') : null)
            ->emptyStateIcon(static::isLocked() ? 'heroicon-o-lock-closed' : 'heroicon-o-user-group')
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

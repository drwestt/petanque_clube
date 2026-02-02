<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CompetitionHistoryResource\Pages;
use App\Models\CompetitionHistory;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompetitionHistoryResource extends Resource
{
    protected static ?string $model = CompetitionHistory::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationParentItem = 'Competitions';

    public static function getNavigationLabel(): string
    {
        return __('sport.competition_history');
    }

    public static function getModelLabel(): string
    {
        return __('sport.competition_history');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.archived_competitions');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false; // Hidden from main navigation, accessed via button
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date')
                    ->label(__('sport.date'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('sport.competition_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => __('sport.competition_type_open'),
                        'members_only' => __('sport.competition_type_members'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'success',
                        'members_only' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('format')
                    ->label(__('sport.competition_format'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'tete_a_tete' => __('sport.format_tete_a_tete'),
                        'doublette_choisi' => __('sport.format_doublette_choisi'),
                        'doublette_melee' => __('sport.format_doublette_melee'),
                        'doublette_mixte_choisi' => __('sport.format_doublette_mixte_choisi'),
                        'doublette_mixte_melee' => __('sport.format_doublette_mixte_melee'),
                        'triplette_choisi' => __('sport.format_triplette_choisi'),
                        'triplette_melee' => __('sport.format_triplette_melee'),
                        'triplette_mixte_choisi' => __('sport.format_triplette_mixte_choisi'),
                        'triplette_mixte_melee' => __('sport.format_triplette_mixte_melee'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('total_teams')
                    ->label(__('sport.total_teams'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_participants')
                    ->label(__('sport.total_participants'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_collected')
                    ->label(__('sport.total_collected'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('winner')
                    ->label(__('sport.winner'))
                    ->icon('heroicon-o-trophy')
                    ->iconColor('warning'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('sport.competition_info'))
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label(__('sport.name')),
                        Infolists\Components\TextEntry::make('date')
                            ->label(__('sport.date'))
                            ->date('d/m/Y'),
                        Infolists\Components\TextEntry::make('type_display')
                            ->label(__('sport.competition_type')),
                        Infolists\Components\TextEntry::make('format_display')
                            ->label(__('sport.competition_format')),
                        Infolists\Components\TextEntry::make('total_teams')
                            ->label(__('sport.total_teams')),
                        Infolists\Components\TextEntry::make('total_participants')
                            ->label(__('sport.total_participants')),
                        Infolists\Components\TextEntry::make('total_collected')
                            ->label(__('sport.total_collected'))
                            ->money('EUR'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make(__('sport.podium'))
                    ->schema([
                        Infolists\Components\TextEntry::make('winner')
                            ->label(__('sport.first_place'))
                            ->icon('heroicon-o-trophy')
                            ->iconColor('warning')
                            ->size('lg'),
                        Infolists\Components\TextEntry::make('second')
                            ->label(__('sport.second_place'))
                            ->icon('heroicon-o-trophy')
                            ->iconColor('gray'),
                        Infolists\Components\TextEntry::make('third')
                            ->label(__('sport.third_place'))
                            ->icon('heroicon-o-trophy')
                            ->iconColor('warning'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make(__('sport.teams'))
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('full_results.teams')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('name')
                                    ->label(__('sport.team_name')),
                                Infolists\Components\TextEntry::make('final_rank')
                                    ->label(__('sport.final_rank'))
                                    ->badge(),
                                Infolists\Components\TextEntry::make('wins')
                                    ->label(__('sport.wins')),
                                Infolists\Components\TextEntry::make('losses')
                                    ->label(__('sport.losses')),
                                Infolists\Components\TextEntry::make('points_for')
                                    ->label(__('sport.points_for')),
                                Infolists\Components\TextEntry::make('points_against')
                                    ->label(__('sport.points_against')),
                            ])
                            ->columns(6),
                    ])
                    ->collapsible(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompetitionHistories::route('/'),
            'view' => Pages\ViewCompetitionHistory::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

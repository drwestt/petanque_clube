<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SeasonResource\Pages;
use App\Filament\App\Resources\SeasonResource\RelationManagers;
use App\Models\Season;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SeasonResource extends Resource
{
    protected static ?string $model = Season::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('sport.seasons');
    }

    public static function getModelLabel(): string
    {
        return __('sport.season');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.seasons');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.season_info'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('sport.season_name'))
                            ->required()
                            ->maxLength(255)
                            ->default(fn () => __('sport.season_default_name', ['year' => now()->year]))
                            ->placeholder(__('sport.season_placeholder')),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\DatePicker::make('start_date')
                                    ->label(__('sport.start_date'))
                                    ->required()
                                    ->displayFormat('d/m/Y')
                                    ->default(fn () => now()->startOfYear()),
                                Forms\Components\DatePicker::make('end_date')
                                    ->label(__('sport.end_date'))
                                    ->required()
                                    ->displayFormat('d/m/Y')
                                    ->afterOrEqual('start_date')
                                    ->default(fn () => now()->endOfYear()),
                            ]),
                        Forms\Components\Toggle::make('is_current')
                            ->label(__('sport.is_current'))
                            ->helperText(__('sport.is_current_helper'))
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('sport.start'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('sport.end'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('season_members_count')
                    ->label(__('sport.members'))
                    ->counts('seasonMembers')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_collected')
                    ->label(__('sport.collected'))
                    ->money('EUR')
                    ->color('success'),
                Tables\Columns\TextColumn::make('total_expected')
                    ->label(__('sport.expected'))
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('collection_rate')
                    ->label(__('sport.rate'))
                    ->suffix('%')
                    ->color(fn ($state): string => match (true) {
                        $state >= 80 => 'success',
                        $state >= 50 => 'warning',
                        default => 'danger',
                    }),
                Tables\Columns\IconColumn::make('is_current')
                    ->label(__('sport.current'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('sport.created_at'))
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_current')
                    ->label(__('sport.is_current')),
            ])
            ->recordUrl(fn (Season $record): string => static::getUrl('view', ['record' => $record]))
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('sport.view')),
                Tables\Actions\Action::make('copy_season')
                    ->label(__('sport.copy'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('info')
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label(__('sport.new_season_name'))
                            ->required()
                            ->default(fn (Season $record) => __('sport.season_default_name', ['year' => now()->year + 1])),
                        Forms\Components\DatePicker::make('start_date')
                            ->label(__('sport.start_date'))
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->default(fn () => now()->addYear()->startOfYear()),
                        Forms\Components\DatePicker::make('end_date')
                            ->label(__('sport.end_date'))
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->default(fn () => now()->addYear()->endOfYear()),
                    ])
                    ->action(function (Season $record, array $data): void {
                        $newSeason = $record->copyToNewSeason(
                            $data['name'],
                            $data['start_date'],
                            $data['end_date']
                        );

                        Notification::make()
                            ->title(__('sport.season_copied'))
                            ->body(__('sport.season_copied_message', ['name' => $newSeason->name, 'count' => $record->seasonMembers()->count()]))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Season $record): bool => $record->seasonMembers()->count() > 0),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('set_current')
                        ->label(__('sport.set_as_current'))
                        ->icon('heroicon-o-star')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (Season $record) => $record->setAsCurrent())
                        ->visible(fn (Season $record): bool => ! $record->is_current),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SeasonMembersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSeasons::route('/'),
            'create' => Pages\CreateSeason::route('/create'),
            'view' => Pages\ViewSeason::route('/{record}'),
            'edit' => Pages\EditSeason::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

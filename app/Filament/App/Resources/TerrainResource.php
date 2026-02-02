<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TerrainResource\Pages;
use App\Models\Terrain;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TerrainResource extends Resource
{
    protected static ?string $model = Terrain::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 50;

    protected static ?string $navigationGroup = 'Settings';

    public static function getNavigationLabel(): string
    {
        return __('sport.terrains');
    }

    public static function getModelLabel(): string
    {
        return __('sport.terrain');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.terrains');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('number')
                    ->label(__('sport.terrain_number'))
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('user_id', auth()->id())),
                Forms\Components\TextInput::make('name')
                    ->label(__('sport.terrain_name'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('location')
                    ->label(__('sport.terrain_location'))
                    ->maxLength(255),
                Forms\Components\Textarea::make('notes')
                    ->label(__('sport.notes'))
                    ->rows(2),
                Forms\Components\Toggle::make('is_active')
                    ->label(__('sport.active'))
                    ->default(true),
                Forms\Components\TextInput::make('sort_order')
                    ->label(__('sport.sort_order'))
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label(__('sport.terrain_number'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.terrain_name'))
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('location')
                    ->label(__('sport.terrain_location'))
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('sport.active'))
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('sport.active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('generate')
                    ->label(__('sport.generate_terrains'))
                    ->icon('heroicon-o-sparkles')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('count')
                            ->label(__('sport.count'))
                            ->numeric()
                            ->required()
                            ->default(fn () => auth()->user()->terrains_count ?? 10)
                            ->minValue(1)
                            ->maxValue(50),
                        Forms\Components\TextInput::make('prefix')
                            ->label(__('sport.prefix'))
                            ->maxLength(10)
                            ->placeholder('A, B, T...'),
                    ])
                    ->action(function (array $data) {
                        $terrains = Terrain::generateForUser(
                            auth()->id(),
                            (int) $data['count'],
                            $data['prefix'] ?? ''
                        );

                        Notification::make()
                            ->title(__('sport.terrains_generated', ['count' => count($terrains)]))
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTerrains::route('/'),
            'create' => Pages\CreateTerrain::route('/create'),
            'edit' => Pages\EditTerrain::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

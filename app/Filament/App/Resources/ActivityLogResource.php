<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 100;

    protected static ?string $navigationGroup = 'Settings';

    public static function getNavigationLabel(): string
    {
        return __('sport.activity_logs');
    }

    public static function getModelLabel(): string
    {
        return __('sport.activity_log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.activity_logs');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('sport.date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('log_type')
                    ->label(__('sport.action'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'create' => __('sport.log_create'),
                        'update' => __('sport.log_update'),
                        'delete' => __('sport.log_delete'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'create' => 'success',
                        'update' => 'warning',
                        'delete' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('model_type')
                    ->label(__('sport.model'))
                    ->formatStateUsing(fn (string $state): string => class_basename($state)),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('sport.description'))
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from_date')
                            ->label(__('sport.from_date'))
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('to_date')
                            ->label(__('sport.to_date'))
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from_date'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['to_date'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from_date'] ?? null) {
                            $indicators['from_date'] = __('sport.from').': '.Carbon::parse($data['from_date'])->format('d/m/Y');
                        }
                        if ($data['to_date'] ?? null) {
                            $indicators['to_date'] = __('sport.to').': '.Carbon::parse($data['to_date'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
                Tables\Filters\SelectFilter::make('log_type')
                    ->label(__('sport.action'))
                    ->options([
                        'create' => __('sport.log_create'),
                        'update' => __('sport.log_update'),
                        'delete' => __('sport.log_delete'),
                    ]),
                Tables\Filters\SelectFilter::make('model_type')
                    ->label(__('sport.model'))
                    ->options([
                        'App\\Models\\Member' => __('sport.member'),
                        'App\\Models\\Transaction' => __('sport.transaction'),
                        'App\\Models\\Season' => __('sport.season'),
                        'App\\Models\\Team' => __('sport.team'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('sport.activity_log'))
                    ->schema([
                        Infolists\Components\TextEntry::make('created_at')
                            ->label(__('sport.date'))
                            ->dateTime('d/m/Y H:i'),
                        Infolists\Components\TextEntry::make('log_type_label')
                            ->label(__('sport.action'))
                            ->badge()
                            ->color(fn (ActivityLog $record): string => match ($record->log_type) {
                                'create' => 'success',
                                'update' => 'warning',
                                'delete' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('model_type')
                            ->label(__('sport.model'))
                            ->formatStateUsing(fn (string $state): string => class_basename($state)),
                        Infolists\Components\TextEntry::make('description')
                            ->label(__('sport.description'))
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make(__('sport.changed_fields'))
                    ->schema([
                        Infolists\Components\KeyValueEntry::make('changed_fields')
                            ->label('')
                            ->getStateUsing(function (ActivityLog $record): array {
                                $changes = $record->changed_fields;
                                $formatted = [];
                                foreach ($changes as $field => $values) {
                                    $formatted[$field] = ($values['old'] ?? '-').' → '.($values['new'] ?? '-');
                                }

                                return $formatted;
                            }),
                    ])
                    ->visible(fn (ActivityLog $record): bool => $record->log_type === 'update' && ! empty($record->changed_fields))
                    ->collapsible(),

                Infolists\Components\Section::make('Détails techniques')
                    ->schema([
                        Infolists\Components\TextEntry::make('ip_address')
                            ->label('IP'),
                        Infolists\Components\TextEntry::make('user_agent')
                            ->label('User Agent'),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(),
            ]);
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
            'index' => Pages\ListActivityLogs::route('/'),
            'view' => Pages\ViewActivityLog::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

<?php

namespace App\Filament\App\Resources\ProductResource\RelationManagers;

use App\Models\StockMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('sport.stock_history');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('sport.date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('sport.action'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in' => __('sport.stock_in'),
                        'out' => __('sport.stock_out'),
                        'adjustment' => __('sport.stock_adjustment'),
                        'loss' => __('sport.stock_loss'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'adjustment' => 'warning',
                        'loss' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('sport.quantity'))
                    ->formatStateUsing(fn (int $state, StockMovement $record): string => ($record->type === 'in' ? '+' : ($record->type === 'out' ? '-' : '')).abs($state)
                    )
                    ->color(fn (StockMovement $record): string => $record->type === 'in' ? 'success' : 'danger')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label(__('sport.unit_price'))
                    ->money('EUR')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('total_value')
                    ->label(__('sport.total'))
                    ->money('EUR'),
                Tables\Columns\TextColumn::make('reason')
                    ->label(__('sport.notes'))
                    ->limit(30)
                    ->tooltip(fn (StockMovement $record) => $record->reason),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('sport.action'))
                    ->options(StockMovement::types()),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }
}

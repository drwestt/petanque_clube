<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\ProductResource\Pages;
use App\Filament\App\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 7;

    public static function isLocked(): bool
    {
        return ! auth()->user()?->hasFeature('stock_access');
    }

    public static function getNavigationLabel(): string
    {
        $label = __('sport.stock');

        return static::isLocked() ? $label.' 🔒' : $label;
    }

    public static function getModelLabel(): string
    {
        return __('sport.product');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.stock');
    }

    public static function getNavigationBadge(): ?string
    {
        if (static::isLocked()) {
            return 'PRO';
        }

        $lowStockCount = static::getEloquentQuery()
            ->where('is_active', true)
            ->whereColumn('quantity_in_stock', '<=', 'min_stock_alert')
            ->count();

        return $lowStockCount > 0 ? (string) $lowStockCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isLocked() ? 'warning' : 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.product_info'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('sport.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('category')
                            ->label(__('sport.category'))
                            ->options(Product::categories())
                            ->required(),
                        Forms\Components\Textarea::make('description')
                            ->label(__('sport.description'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('image')
                            ->label(__('sport.photo'))
                            ->image()
                            ->directory('products')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(__('sport.pricing'))
                    ->schema([
                        Forms\Components\TextInput::make('purchase_price')
                            ->label(__('sport.purchase_price'))
                            ->numeric()
                            ->prefix('€')
                            ->required()
                            ->minValue(0),
                        Forms\Components\TextInput::make('selling_price')
                            ->label(__('sport.selling_price'))
                            ->numeric()
                            ->prefix('€')
                            ->required()
                            ->minValue(0),
                        Forms\Components\Select::make('unit')
                            ->label(__('sport.unit'))
                            ->options(Product::units())
                            ->default('piece'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make(__('sport.stock_management'))
                    ->schema([
                        Forms\Components\TextInput::make('quantity_in_stock')
                            ->label(__('sport.quantity_in_stock'))
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Forms\Components\TextInput::make('min_stock_alert')
                            ->label(__('sport.min_stock_alert'))
                            ->numeric()
                            ->default(5)
                            ->minValue(0)
                            ->helperText(__('sport.min_stock_alert_help')),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('sport.active'))
                            ->default(true),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->circular()
                    ->size(40),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('sport.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->label(__('sport.category'))
                    ->formatStateUsing(fn (?string $state): string => $state ? (Product::categories()[$state] ?? $state) : '-')
                    ->badge(),
                Tables\Columns\TextColumn::make('purchase_price')
                    ->label(__('sport.purchase_price'))
                    ->money('EUR')
                    ->sortable()
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('selling_price')
                    ->label(__('sport.selling_price'))
                    ->money('EUR')
                    ->sortable()
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('quantity_in_stock')
                    ->label(__('sport.stock'))
                    ->sortable()
                    ->alignCenter()
                    ->color(fn (Product $record): string => match (true) {
                        $record->isOutOfStock() => 'danger',
                        $record->isLowStock() => 'warning',
                        default => 'success',
                    })
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('min_stock_alert')
                    ->label(__('sport.alert'))
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('stock_status')
                    ->label(__('sport.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'out_of_stock' => __('sport.out_of_stock'),
                        'low_stock' => __('sport.low_stock'),
                        'in_stock' => __('sport.in_stock'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'out_of_stock' => 'danger',
                        'low_stock' => 'warning',
                        'in_stock' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('sport.active'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label(__('sport.category'))
                    ->options(Product::categories()),
                Tables\Filters\TernaryFilter::make('low_stock')
                    ->label(__('sport.low_stock'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereColumn('quantity_in_stock', '<=', 'min_stock_alert'),
                        false: fn (Builder $query) => $query->whereColumn('quantity_in_stock', '>', 'min_stock_alert'),
                    ),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('sport.active')),
            ])
            ->actions([
                Tables\Actions\Action::make('add_stock')
                    ->label(__('sport.add_stock'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn () => ! static::isLocked())
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label(__('sport.quantity'))
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\TextInput::make('unit_price')
                            ->label(__('sport.purchase_price'))
                            ->numeric()
                            ->prefix('€')
                            ->default(fn (Product $record) => $record->purchase_price),
                        Forms\Components\Textarea::make('reason')
                            ->label(__('sport.notes'))
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data) {
                        $record->addStock(
                            (int) $data['quantity'],
                            $data['unit_price'] ?? null,
                            $data['reason'] ?? null
                        );
                        Notification::make()
                            ->title(__('sport.stock_added'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('remove_stock')
                    ->label(__('sport.remove_stock'))
                    ->icon('heroicon-o-minus-circle')
                    ->color('danger')
                    ->visible(fn (Product $record) => ! static::isLocked() && $record->quantity_in_stock > 0)
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label(__('sport.quantity'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(fn (Product $record) => $record->quantity_in_stock),
                        Forms\Components\Textarea::make('reason')
                            ->label(__('sport.notes'))
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data) {
                        $record->removeStock(
                            (int) $data['quantity'],
                            null,
                            $data['reason'] ?? null
                        );
                        Notification::make()
                            ->title(__('sport.stock_removed'))
                            ->success()
                            ->send();
                    }),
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
            ->emptyStateIcon(static::isLocked() ? 'heroicon-o-lock-closed' : 'heroicon-o-cube')
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\MovementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

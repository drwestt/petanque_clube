<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TransactionResource\Pages;
use App\Models\Season;
use App\Models\Transaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 6;

    public static function isLocked(): bool
    {
        // Vérifier si l'utilisateur a la fonctionnalité budget
        if (! auth()->user()?->hasFeature('budget_access')) {
            return true;
        }

        // Si connecté en tant que membre du bureau, vérifier la permission
        if (\App\Models\User::isBoardMemberSession()) {
            return ! \App\Models\User::canAccessBudget();
        }

        return false;
    }

    public static function getNavigationLabel(): string
    {
        $label = __('sport.budget');

        return static::isLocked() ? $label.' 🔒' : $label;
    }

    public static function getModelLabel(): string
    {
        return __('sport.transaction');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.budget');
    }

    public static function getNavigationBadge(): ?string
    {
        return static::isLocked() ? 'PRO' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isLocked() ? 'warning' : null;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.transaction'))
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label(__('sport.transaction_type'))
                            ->options([
                                'income' => __('sport.income_label'),
                                'expense' => __('sport.expense_label'),
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('category', null)),

                        Forms\Components\Select::make('category')
                            ->label(__('sport.category'))
                            ->options(fn (Forms\Get $get): array => $get('type') ? Transaction::categoriesByType($get('type')) : []
                            )
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('amount')
                            ->label(__('sport.amount'))
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->minValue(0.01),

                        Forms\Components\TextInput::make('description')
                            ->label(__('sport.description'))
                            ->required()
                            ->maxLength(255)
                            ->placeholder(__('sport.transaction_amount_placeholder')),

                        Forms\Components\DatePicker::make('date')
                            ->label(__('sport.date'))
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->default(now()),

                        Forms\Components\Select::make('season_id')
                            ->label(__('sport.season'))
                            ->relationship(
                                name: 'season',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('user_id', auth()->id())
                            )
                            ->preload()
                            ->default(fn () => Season::where('user_id', auth()->id())->where('is_current', true)->first()?->id),

                        Forms\Components\Select::make('payment_method')
                            ->label(__('sport.payment_method'))
                            ->options(Transaction::paymentMethods()),

                        Forms\Components\FileUpload::make('invoice_path')
                            ->label(__('sport.invoice'))
                            ->directory('invoices')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable()
                            ->helperText('PDF ou image, max 5 Mo'),

                        Forms\Components\Textarea::make('notes')
                            ->label(__('sport.notes'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label(__('sport.date'))
                    ->date('m/Y')
                    ->sortable()
                    ->size('sm'),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('sport.transaction_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'income' ? __('sport.income') : __('sport.expense'))
                    ->color(fn (string $state): string => $state === 'income' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('category')
                    ->label(__('sport.category'))
                    ->formatStateUsing(fn (string $state, $record): string => Transaction::categoriesByType($record->type)[$state] ?? $state
                    )
                    ->searchable()
                    ->size('sm')
                    ->wrap(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('sport.description'))
                    ->searchable()
                    ->limit(30)
                    ->size('sm')
                    ->tooltip(fn ($record) => $record->description),
                Tables\Columns\TextColumn::make('amount')
                    ->label(__('sport.amount'))
                    ->money('EUR')
                    ->color(fn ($record): string => $record->type === 'income' ? 'success' : 'danger')
                    ->sortable()
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('season.name')
                    ->label(__('sport.season'))
                    ->placeholder('-')
                    ->size('sm')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('invoice_path')
                    ->label(__('sport.invoice'))
                    ->icon(fn ($state): string => $state ? 'heroicon-o-document' : 'heroicon-o-x-mark')
                    ->color(fn ($state): string => $state ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('sport.transaction_type'))
                    ->options([
                        'income' => __('sport.income'),
                        'expense' => __('sport.expense'),
                    ]),
                Tables\Filters\SelectFilter::make('season_id')
                    ->label(__('sport.season'))
                    ->relationship(
                        name: 'season',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('user_id', auth()->id())
                    )
                    ->preload(),
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label(__('sport.from')),
                        Forms\Components\DatePicker::make('until')
                            ->label(__('sport.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators['from'] = __('sport.from').' '.\Carbon\Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators['until'] = __('sport.until').' '.\Carbon\Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('download_invoice')
                    ->label(__('sport.invoice'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (Transaction $record): ?string => $record->invoice_path ? asset('storage/'.$record->invoice_path) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (Transaction $record): bool => ! static::isLocked() && (bool) $record->invoice_path),
                Tables\Actions\EditAction::make()
                    ->visible(fn () => ! static::isLocked()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label(__('sport.export'))
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn () => route('transactions.export'))
                    ->openUrlInNewTab()
                    ->visible(fn () => ! static::isLocked()),
            ])
            ->emptyStateHeading(static::isLocked() ? __('sport.feature_locked') : __('sport.no_results'))
            ->emptyStateDescription(static::isLocked() ? __('sport.upgrade_to_unlock') : null)
            ->emptyStateIcon(static::isLocked() ? 'heroicon-o-lock-closed' : 'heroicon-o-banknotes');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

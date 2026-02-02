<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SubscriptionResource\Pages;
use App\Models\Member;
use App\Models\Season;
use App\Models\Subscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Cotisations';

    protected static ?string $modelLabel = 'Cotisation';

    protected static ?string $pluralModelLabel = 'Cotisations';

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        $user = auth()->user();

        return $form
            ->schema([
                Forms\Components\Section::make('Cotisation')
                    ->schema([
                        Forms\Components\Select::make('member_id')
                            ->label('Membre')
                            ->relationship(
                                name: 'member',
                                titleAttribute: 'first_name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('user_id', auth()->id())
                            )
                            ->getOptionLabelFromRecordUsing(fn (Member $record) => $record->full_name)
                            ->searchable(['first_name', 'last_name'])
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state) use ($user) {
                                if ($state) {
                                    $member = Member::find($state);
                                    if ($member) {
                                        $amount = self::calculateAmount($member, $user);
                                        $set('amount', $amount);
                                        $set('_member_details', self::getMemberDetails($member, $user));
                                    }
                                }
                            }),
                        Forms\Components\Select::make('season_id')
                            ->label('Saison')
                            ->relationship(
                                name: 'season',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('user_id', auth()->id())
                            )
                            ->preload()
                            ->required()
                            ->default(fn () => Season::where('user_id', auth()->id())->where('is_current', true)->first()?->id),

                        Forms\Components\Placeholder::make('_member_details')
                            ->label('Détail du calcul')
                            ->content(function (Forms\Get $get) use ($user): string {
                                $memberId = $get('member_id');
                                if (! $memberId) {
                                    return 'Sélectionnez un membre pour voir le détail.';
                                }
                                $member = Member::find($memberId);
                                if (! $member) {
                                    return '-';
                                }

                                return self::getMemberDetails($member, $user);
                            })
                            ->columnSpanFull(),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('amount')
                                    ->label('Montant total')
                                    ->required()
                                    ->numeric()
                                    ->prefix('€')
                                    ->helperText('Calculé automatiquement, modifiable si besoin.'),
                                Forms\Components\TextInput::make('amount_paid')
                                    ->label('Montant payé')
                                    ->required()
                                    ->numeric()
                                    ->prefix('€')
                                    ->default(0),
                            ]),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('payment_method')
                                    ->label('Moyen de paiement')
                                    ->options(Subscription::paymentMethods()),
                                Forms\Components\DatePicker::make('paid_at')
                                    ->label('Date de paiement')
                                    ->displayFormat('d/m/Y'),
                            ]),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ]),
            ]);
    }

    protected static function calculateAmount(Member $member, $user): float
    {
        $amount = 0;

        if ($member->is_licensed) {
            $amount += (float) ($user->default_license_price ?? 0);
        }

        if ($member->has_locker) {
            $amount += (float) ($user->default_locker_price ?? 0);
        }

        if ($member->has_member_card) {
            $amount += (float) ($user->default_card_price ?? 0);
        }

        return $amount;
    }

    protected static function getMemberDetails(Member $member, $user): string
    {
        $lines = [];
        $total = 0;

        if ($member->is_licensed) {
            $price = (float) ($user->default_license_price ?? 0);
            $lines[] = '✓ Licence : '.number_format($price, 2).' €';
            $total += $price;
        } else {
            $lines[] = '✗ Licence : non';
        }

        if ($member->has_locker) {
            $price = (float) ($user->default_locker_price ?? 0);
            $lines[] = '✓ Casier : '.number_format($price, 2).' €';
            $total += $price;
        } else {
            $lines[] = '✗ Casier : non';
        }

        if ($member->has_member_card) {
            $price = (float) ($user->default_card_price ?? 0);
            $lines[] = '✓ Carte membre : '.number_format($price, 2).' €';
            $total += $price;
        } else {
            $lines[] = '✗ Carte membre : non';
        }

        $lines[] = '―――――――――――';
        $lines[] = '**Total : '.number_format($total, 2).' €**';

        return implode("\n", $lines);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label('Membre')
                    ->searchable(['member.first_name', 'member.last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('season.name')
                    ->label('Saison')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Montant')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount_paid')
                    ->label('Payé')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('remaining')
                    ->label('Reste')
                    ->money('EUR')
                    ->color(fn ($state): string => $state > 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'Payé',
                        'partial' => 'Partiel',
                        'pending' => 'En attente',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        'pending' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Paiement')
                    ->formatStateUsing(fn (?string $state): string => $state ? Subscription::paymentMethods()[$state] ?? $state : '-'),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Payé le')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('season_id')
                    ->label('Saison')
                    ->relationship(
                        name: 'season',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('user_id', auth()->id())
                    )
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'paid' => 'Payé',
                        'partial' => 'Partiel',
                        'pending' => 'En attente',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Moyen de paiement')
                    ->options(Subscription::paymentMethods()),
            ])
            ->actions([
                Tables\Actions\Action::make('record_payment')
                    ->label('Enregistrer paiement')
                    ->icon('heroicon-o-currency-euro')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('payment_amount')
                            ->label('Montant')
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->default(fn (Subscription $record) => $record->remaining),
                        Forms\Components\Select::make('payment_method')
                            ->label('Moyen de paiement')
                            ->options(Subscription::paymentMethods())
                            ->required(),
                    ])
                    ->action(function (Subscription $record, array $data): void {
                        $record->recordPayment($data['payment_amount'], $data['payment_method']);
                    })
                    ->visible(fn (Subscription $record): bool => $record->status !== 'paid'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
            'edit' => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('member', fn (Builder $query) => $query->where('user_id', auth()->id()));
    }
}

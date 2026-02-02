<?php

namespace App\Filament\App\Resources\SeasonResource\RelationManagers;

use App\Models\Member;
use App\Models\Subscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    protected static ?string $title = 'Cotisations des membres';

    protected static ?string $recordTitleAttribute = 'member.full_name';

    public function form(Form $form): Form
    {
        $user = auth()->user();

        return $form
            ->schema([
                Forms\Components\Select::make('member_id')
                    ->label('Membre')
                    ->options(function () {
                        // Get members not already in this season
                        $existingMemberIds = $this->getOwnerRecord()
                            ->subscriptions()
                            ->pluck('member_id')
                            ->toArray();

                        return Member::where('user_id', auth()->id())
                            ->whereNotIn('id', $existingMemberIds)
                            ->get()
                            ->mapWithKeys(fn ($member) => [$member->id => $member->full_name]);
                    })
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Forms\Set $set, ?string $state) use ($user) {
                        if ($state) {
                            $member = Member::find($state);
                            if ($member) {
                                $amount = $this->calculateAmount($member, $user);
                                $set('amount', $amount);
                            }
                        }
                    }),

                Forms\Components\Placeholder::make('member_details')
                    ->label('Détail')
                    ->content(function (Forms\Get $get) use ($user): string {
                        $memberId = $get('member_id');
                        if (! $memberId) {
                            return 'Sélectionnez un membre';
                        }
                        $member = Member::find($memberId);
                        if (! $member) {
                            return '-';
                        }

                        return $this->getMemberDetails($member, $user);
                    })
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('amount')
                    ->label('Montant')
                    ->required()
                    ->numeric()
                    ->prefix('€'),

                Forms\Components\TextInput::make('amount_paid')
                    ->label('Montant payé')
                    ->numeric()
                    ->prefix('€')
                    ->default(0),

                Forms\Components\Select::make('payment_method')
                    ->label('Moyen de paiement')
                    ->options(Subscription::paymentMethods()),

                Forms\Components\Textarea::make('notes')
                    ->label('Notes')
                    ->rows(2),
            ]);
    }

    protected function calculateAmount(Member $member, $user): float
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

    protected function getMemberDetails(Member $member, $user): string
    {
        $parts = [];
        if ($member->is_licensed) {
            $parts[] = 'Licence: '.number_format($user->default_license_price ?? 0, 2).'€';
        }
        if ($member->has_locker) {
            $parts[] = 'Casier: '.number_format($user->default_locker_price ?? 0, 2).'€';
        }
        if ($member->has_member_card) {
            $parts[] = 'Carte: '.number_format($user->default_card_price ?? 0, 2).'€';
        }

        return empty($parts) ? 'Aucune option' : implode(' | ', $parts);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label('Membre')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('member', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    }),
                Tables\Columns\IconColumn::make('member.is_licensed')
                    ->label('Licence')
                    ->boolean(),
                Tables\Columns\IconColumn::make('member.has_locker')
                    ->label('Casier')
                    ->boolean(),
                Tables\Columns\IconColumn::make('member.has_member_card')
                    ->label('Carte')
                    ->boolean(),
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
                    ->formatStateUsing(fn (?string $state): string => $state ? Subscription::paymentMethods()[$state] ?? $state : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'paid' => 'Payé',
                        'partial' => 'Partiel',
                        'pending' => 'En attente',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Ajouter un membre')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['amount_paid'] = $data['amount_paid'] ?? 0;

                        return $data;
                    })
                    ->after(function ($record) {
                        $record->updateStatus();
                    }),
                Tables\Actions\Action::make('add_all_members')
                    ->label('Ajouter tous les membres')
                    ->icon('heroicon-o-user-group')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Ajouter tous les membres')
                    ->modalDescription('Voulez-vous ajouter tous les membres actifs à cette saison ?')
                    ->action(function () {
                        $user = auth()->user();
                        $season = $this->getOwnerRecord();
                        $existingMemberIds = $season->subscriptions()->pluck('member_id')->toArray();

                        $members = Member::where('user_id', auth()->id())
                            ->where('is_active', true)
                            ->whereNotIn('id', $existingMemberIds)
                            ->get();

                        foreach ($members as $member) {
                            $amount = $this->calculateAmount($member, $user);
                            Subscription::create([
                                'member_id' => $member->id,
                                'season_id' => $season->id,
                                'amount' => $amount,
                                'amount_paid' => 0,
                                'status' => 'pending',
                            ]);
                        }

                        \Filament\Notifications\Notification::make()
                            ->title($members->count().' membre(s) ajouté(s)')
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('record_payment')
                    ->label('Paiement')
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
                Tables\Actions\EditAction::make()
                    ->after(function ($record) {
                        $record->updateStatus();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

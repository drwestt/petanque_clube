<?php

namespace App\Filament\App\Resources\SeasonResource\RelationManagers;

use App\Models\Member;
use App\Models\SeasonMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SeasonMembersRelationManager extends RelationManager
{
    protected static string $relationship = 'seasonMembers';

    protected static ?string $recordTitleAttribute = 'member.full_name';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('sport.season_members');
    }

    public function form(Form $form): Form
    {
        $user = auth()->user();

        return $form
            ->schema([
                Forms\Components\Select::make('member_id')
                    ->label(__('sport.member'))
                    ->options(function () {
                        $existingMemberIds = $this->getOwnerRecord()
                            ->seasonMembers()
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
                                $set('has_license', $member->is_licensed);
                                $set('has_locker', $member->has_locker);
                                $set('has_card', $member->has_member_card);
                                $this->recalculateAmounts($set, $user, $member->is_licensed, $member->has_locker, $member->has_member_card);
                            }
                        }
                    }),

                Forms\Components\Section::make('Options')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Toggle::make('has_license')
                                    ->label(__('sport.license'))
                                    ->live()
                                    ->afterStateUpdated(fn (Forms\Set $set, Forms\Get $get, $state) => $this->recalculateAmounts($set, $user, $state, $get('has_locker'), $get('has_card'))
                                    ),
                                Forms\Components\Toggle::make('has_locker')
                                    ->label(__('sport.locker'))
                                    ->live()
                                    ->afterStateUpdated(fn (Forms\Set $set, Forms\Get $get, $state) => $this->recalculateAmounts($set, $user, $get('has_license'), $state, $get('has_card'))
                                    ),
                                Forms\Components\Toggle::make('has_card')
                                    ->label(__('sport.member_card'))
                                    ->live()
                                    ->afterStateUpdated(fn (Forms\Set $set, Forms\Get $get, $state) => $this->recalculateAmounts($set, $user, $get('has_license'), $get('has_locker'), $state)
                                    ),
                            ]),
                    ]),

                Forms\Components\Section::make(__('sport.amount'))
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('license_amount')
                                    ->label(__('sport.license_price'))
                                    ->numeric()
                                    ->prefix('€')
                                    ->disabled(),
                                Forms\Components\TextInput::make('locker_amount')
                                    ->label(__('sport.locker_price'))
                                    ->numeric()
                                    ->prefix('€')
                                    ->disabled(),
                                Forms\Components\TextInput::make('card_amount')
                                    ->label(__('sport.card_price'))
                                    ->numeric()
                                    ->prefix('€')
                                    ->disabled(),
                            ]),
                        Forms\Components\TextInput::make('total_amount')
                            ->label(__('sport.total_amount'))
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                    ]),

                Forms\Components\Section::make(__('sport.payment'))
                    ->schema([
                        Forms\Components\TextInput::make('amount_paid')
                            ->label(__('sport.amount_paid'))
                            ->numeric()
                            ->prefix('€')
                            ->default(0),
                        Forms\Components\Select::make('payment_method')
                            ->label(__('sport.payment_method'))
                            ->options(SeasonMember::paymentMethods()),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('sport.notes'))
                            ->rows(2),
                    ]),
            ]);
    }

    protected function recalculateAmounts(Forms\Set $set, $user, bool $hasLicense, bool $hasLocker, bool $hasCard): void
    {
        $licenseAmount = $hasLicense ? ($user->default_license_price ?? 0) : 0;
        $lockerAmount = $hasLocker ? ($user->default_locker_price ?? 0) : 0;
        $cardAmount = $hasCard ? ($user->default_card_price ?? 0) : 0;

        $set('license_amount', $licenseAmount);
        $set('locker_amount', $lockerAmount);
        $set('card_amount', $cardAmount);
        $set('total_amount', $licenseAmount + $lockerAmount + $cardAmount);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label(__('sport.member'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('member', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    }),
                Tables\Columns\IconColumn::make('has_license')
                    ->label(__('sport.license'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('has_locker')
                    ->label(__('sport.locker'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('has_card')
                    ->label(__('sport.member_card'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label(__('sport.amount'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount_paid')
                    ->label(__('sport.paid'))
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('remaining')
                    ->label(__('sport.remaining'))
                    ->money('EUR')
                    ->color(fn ($state): string => $state > 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label(__('sport.payment_status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => __('sport.paid'),
                        'partial' => __('sport.partial'),
                        'pending' => __('sport.pending'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        'pending' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label(__('sport.payment'))
                    ->formatStateUsing(fn (?string $state): string => $state ? SeasonMember::paymentMethods()[$state] ?? $state : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label(__('sport.payment_status'))
                    ->options([
                        'paid' => __('sport.paid'),
                        'partial' => __('sport.partial'),
                        'pending' => __('sport.pending'),
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label(__('sport.add_member'))
                    ->mutateFormDataUsing(function (array $data): array {
                        $user = auth()->user();
                        $data['license_amount'] = $data['has_license'] ? ($user->default_license_price ?? 0) : 0;
                        $data['locker_amount'] = $data['has_locker'] ? ($user->default_locker_price ?? 0) : 0;
                        $data['card_amount'] = $data['has_card'] ? ($user->default_card_price ?? 0) : 0;
                        $data['total_amount'] = $data['license_amount'] + $data['locker_amount'] + $data['card_amount'];
                        $data['amount_paid'] = $data['amount_paid'] ?? 0;

                        if ($data['amount_paid'] >= $data['total_amount'] && $data['total_amount'] > 0) {
                            $data['payment_status'] = 'paid';
                            $data['paid_at'] = now();
                        } elseif ($data['amount_paid'] > 0) {
                            $data['payment_status'] = 'partial';
                        } else {
                            $data['payment_status'] = 'pending';
                        }

                        return $data;
                    }),
                Tables\Actions\Action::make('add_all_members')
                    ->label(__('sport.add_all_members'))
                    ->icon('heroicon-o-user-group')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.add_all_members'))
                    ->modalDescription(__('sport.add_all_members_confirm'))
                    ->action(function () {
                        $user = auth()->user();
                        $season = $this->getOwnerRecord();
                        $existingMemberIds = $season->seasonMembers()->pluck('member_id')->toArray();

                        $members = Member::where('user_id', auth()->id())
                            ->where('is_active', true)
                            ->whereNotIn('id', $existingMemberIds)
                            ->get();

                        foreach ($members as $member) {
                            $licenseAmount = $member->is_licensed ? ($user->default_license_price ?? 0) : 0;
                            $lockerAmount = $member->has_locker ? ($user->default_locker_price ?? 0) : 0;
                            $cardAmount = $member->has_member_card ? ($user->default_card_price ?? 0) : 0;

                            SeasonMember::create([
                                'season_id' => $season->id,
                                'member_id' => $member->id,
                                'has_license' => $member->is_licensed,
                                'has_locker' => $member->has_locker,
                                'has_card' => $member->has_member_card,
                                'license_amount' => $licenseAmount,
                                'locker_amount' => $lockerAmount,
                                'card_amount' => $cardAmount,
                                'total_amount' => $licenseAmount + $lockerAmount + $cardAmount,
                                'amount_paid' => 0,
                                'payment_status' => 'pending',
                            ]);
                        }

                        \Filament\Notifications\Notification::make()
                            ->title($members->count().' '.__('sport.members').' '.__('sport.add'))
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('record_payment')
                    ->label(__('sport.payment'))
                    ->icon('heroicon-o-currency-euro')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('payment_amount')
                            ->label(__('sport.amount'))
                            ->required()
                            ->numeric()
                            ->prefix('€')
                            ->default(fn (SeasonMember $record) => $record->remaining),
                        Forms\Components\Select::make('payment_method')
                            ->label(__('sport.payment_method'))
                            ->options(SeasonMember::paymentMethods())
                            ->required(),
                    ])
                    ->action(function (SeasonMember $record, array $data): void {
                        $record->recordPayment($data['payment_amount'], $data['payment_method']);

                        \Filament\Notifications\Notification::make()
                            ->title(__('sport.payment_recorded'))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (SeasonMember $record): bool => $record->payment_status !== 'paid'),
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $user = auth()->user();
                        $data['license_amount'] = $data['has_license'] ? ($user->default_license_price ?? 0) : 0;
                        $data['locker_amount'] = $data['has_locker'] ? ($user->default_locker_price ?? 0) : 0;
                        $data['card_amount'] = $data['has_card'] ? ($user->default_card_price ?? 0) : 0;
                        $data['total_amount'] = $data['license_amount'] + $data['locker_amount'] + $data['card_amount'];

                        if ($data['amount_paid'] >= $data['total_amount'] && $data['total_amount'] > 0) {
                            $data['payment_status'] = 'paid';
                            $data['paid_at'] = $data['paid_at'] ?? now();
                        } elseif ($data['amount_paid'] > 0) {
                            $data['payment_status'] = 'partial';
                        } else {
                            $data['payment_status'] = 'pending';
                        }

                        return $data;
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\LockerResource\Pages;
use App\Models\Locker;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LockerResource extends Resource
{
    protected static ?string $model = Locker::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('sport.lockers');
    }

    public static function getModelLabel(): string
    {
        return __('sport.locker');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.lockers');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.locker'))
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label(__('sport.locker_number'))
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('user_id', auth()->id())),
                        Forms\Components\TextInput::make('location')
                            ->label(__('sport.locker_location'))
                            ->maxLength(255)
                            ->placeholder(__('sport.location_placeholder')),
                        Forms\Components\Select::make('member_id')
                            ->label(__('sport.assigned_to'))
                            ->options(function () {
                                return Member::where('user_id', auth()->id())
                                    ->get()
                                    ->mapWithKeys(fn ($member) => [$member->id => $member->full_name]);
                            })
                            ->searchable()
                            ->placeholder(__('sport.free')),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('sport.notes'))
                            ->rows(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('N°')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('location')
                    ->label(__('sport.locker_location'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label(__('sport.assigned_to'))
                    ->placeholder(__('sport.free'))
                    ->badge()
                    ->color(fn ($state): string => $state ? 'success' : 'gray'),
                Tables\Columns\IconColumn::make('is_available')
                    ->label(__('sport.available'))
                    ->boolean()
                    ->getStateUsing(fn (Locker $record): bool => $record->isAvailable())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('available')
                    ->label(__('sport.availability'))
                    ->placeholder(__('sport.all_lockers'))
                    ->trueLabel(__('sport.free_lockers'))
                    ->falseLabel(__('sport.occupied_lockers'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('member_id'),
                        false: fn (Builder $query) => $query->whereNotNull('member_id'),
                    ),
            ])
            ->actions([
                Tables\Actions\Action::make('assign')
                    ->label(__('sport.assign'))
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->form([
                        Forms\Components\Select::make('member_id')
                            ->label(__('sport.member'))
                            ->options(function () {
                                return Member::where('user_id', auth()->id())
                                    ->where('has_locker', false)
                                    ->get()
                                    ->mapWithKeys(fn ($member) => [$member->id => $member->full_name]);
                            })
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Locker $record, array $data): void {
                        $member = Member::find($data['member_id']);
                        if ($member) {
                            $record->assignTo($member);
                            Notification::make()
                                ->title(__('sport.locker_assigned'))
                                ->body(__('sport.locker_assigned_to', ['number' => $record->number, 'name' => $member->full_name]))
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(fn (Locker $record): bool => $record->isAvailable()),
                Tables\Actions\Action::make('release')
                    ->label(__('sport.release'))
                    ->icon('heroicon-o-user-minus')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.release_locker'))
                    ->modalDescription(fn (Locker $record): string => __('sport.release_locker_confirm', ['number' => $record->number, 'name' => $record->member->full_name]))
                    ->action(function (Locker $record): void {
                        $memberName = $record->member->full_name;
                        $record->release();
                        Notification::make()
                            ->title(__('sport.locker_released'))
                            ->body(__('sport.locker_released_from', ['number' => $record->number, 'name' => $memberName]))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Locker $record): bool => ! $record->isAvailable()),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('generate_lockers')
                    ->label(__('sport.generate_lockers'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('gray')
                    ->form([
                        Forms\Components\TextInput::make('start')
                            ->label(__('sport.start_number'))
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\TextInput::make('count')
                            ->label(__('sport.count'))
                            ->numeric()
                            ->default(10)
                            ->required()
                            ->maxValue(fn () => auth()->user()->isPro() ? 100 : auth()->user()->getRemainingLimits()['lockers']),
                        Forms\Components\TextInput::make('prefix')
                            ->label(__('sport.prefix'))
                            ->placeholder('Ex: A-')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('location')
                            ->label(__('sport.locker_location'))
                            ->maxLength(255),
                    ])
                    ->action(function (array $data): void {
                        $user = auth()->user();
                        $created = 0;
                        $prefix = $data['prefix'] ?? '';
                        $remaining = $user->isPro() ? PHP_INT_MAX : $user->getRemainingLimits()['lockers'];

                        for ($i = 0; $i < $data['count'] && $created < $remaining; $i++) {
                            $number = $prefix.($data['start'] + $i);

                            $exists = Locker::where('user_id', auth()->id())
                                ->where('number', $number)
                                ->exists();

                            if (! $exists) {
                                Locker::create([
                                    'user_id' => auth()->id(),
                                    'number' => $number,
                                    'location' => $data['location'] ?? null,
                                ]);
                                $created++;
                            }
                        }

                        Notification::make()
                            ->title(__('sport.lockers_created', ['count' => $created]))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (): bool => auth()->user()->canCreateLocker()),
            ])
            ->defaultSort('number');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLockers::route('/'),
            'create' => Pages\CreateLocker::route('/create'),
            'edit' => Pages\EditLocker::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

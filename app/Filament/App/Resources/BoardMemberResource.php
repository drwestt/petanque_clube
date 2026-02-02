<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\BoardMemberResource\Pages;
use App\Models\BoardMember;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BoardMemberResource extends Resource
{
    protected static ?string $model = BoardMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('sport.board_members');
    }

    public static function getModelLabel(): string
    {
        return __('sport.board_member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.board_members');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('sport.club_management');
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Cacher aux membres du bureau (seul le propriétaire peut gérer le bureau)
        return ! \App\Models\User::isBoardMemberSession();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.board_member_info'))
                    ->schema([
                        Forms\Components\Select::make('member_id')
                            ->label(__('sport.member'))
                            ->options(function () {
                                // Membres du club qui ne sont pas déjà dans le bureau
                                $existingMemberIds = BoardMember::where('user_id', auth()->id())
                                    ->pluck('member_id')
                                    ->toArray();

                                return Member::where('user_id', auth()->id())
                                    ->whereNotIn('id', $existingMemberIds)
                                    ->get()
                                    ->pluck('full_name', 'id');
                            })
                            ->searchable()
                            ->required()
                            ->disabledOn('edit')
                            ->helperText(__('sport.board_member_select_helper')),

                        Forms\Components\Select::make('role')
                            ->label(__('sport.role'))
                            ->options(BoardMember::roles())
                            ->required(),

                        Forms\Components\TextInput::make('password')
                            ->label(__('sport.password'))
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(6)
                            ->helperText(fn (string $operation): string => $operation === 'edit'
                                    ? __('sport.password_change_helper')
                                    : __('sport.password_create_helper')
                            ),

                        Forms\Components\Toggle::make('can_access_budget')
                            ->label(__('sport.can_access_budget'))
                            ->helperText(__('sport.can_access_budget_helper'))
                            ->default(false),

                        Forms\Components\Toggle::make('is_active')
                            ->label(__('sport.is_active'))
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label(__('sport.member'))
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('role')
                    ->label(__('sport.role'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => BoardMember::roles()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'president' => 'success',
                        'treasurer' => 'warning',
                        'secretary' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('can_access_budget')
                    ->label(__('sport.budget'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('sport.active'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('last_login_at')
                    ->label(__('sport.last_login'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder(__('sport.never'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label(__('sport.role'))
                    ->options(BoardMember::roles()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('sport.active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('reset_password')
                    ->label(__('sport.reset_password'))
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->form([
                        Forms\Components\TextInput::make('new_password')
                            ->label(__('sport.new_password'))
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6),
                        Forms\Components\TextInput::make('new_password_confirmation')
                            ->label(__('sport.confirm_new_password'))
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('new_password'),
                    ])
                    ->action(function (BoardMember $record, array $data) {
                        $record->update(['password' => $data['new_password']]);

                        Notification::make()
                            ->title(__('sport.password_reset_success'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBoardMembers::route('/'),
            'create' => Pages\CreateBoardMember::route('/create'),
            'edit' => Pages\EditBoardMember::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }
}

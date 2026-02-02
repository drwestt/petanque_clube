<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AncienMemberResource\Pages;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AncienMemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'anciens-membres';

    public static function getNavigationLabel(): string
    {
        return __('sport.former_members');
    }

    public static function getModelLabel(): string
    {
        return __('sport.former_member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.former_members');
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getEloquentQuery()->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('sport.personal_info'))
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('first_name')
                                    ->label(__('sport.first_name'))
                                    ->disabled(),
                                Forms\Components\TextInput::make('last_name')
                                    ->label(__('sport.last_name'))
                                    ->disabled(),
                                Forms\Components\TextInput::make('email')
                                    ->label(__('sport.email'))
                                    ->disabled(),
                                Forms\Components\TextInput::make('phone')
                                    ->label(__('sport.phone'))
                                    ->disabled(),
                            ]),
                    ]),
                Forms\Components\Section::make(__('sport.archive_info'))
                    ->schema([
                        Forms\Components\DateTimePicker::make('archived_at')
                            ->label(__('sport.archived_at'))
                            ->disabled(),
                        Forms\Components\Placeholder::make('auto_delete')
                            ->label(__('sport.auto_delete_info'))
                            ->content(fn (Member $record) => $record->archived_at
                                ? __('sport.auto_delete_date', ['date' => $record->archived_at->addYear()->format('d/m/Y')])
                                : '-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name='.urlencode($record->full_name).'&color=7F9CF5&background=EBF4FF'),
                Tables\Columns\TextColumn::make('full_name')
                    ->label(__('sport.name'))
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['first_name']),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('sport.email'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('sport.phone'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('position')
                    ->label(__('sport.position'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pointeur' => __('sport.position_pointeur'),
                        'tireur' => __('sport.position_tireur'),
                        'milieu' => __('sport.position_milieu'),
                        default => '-',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pointeur' => 'success',
                        'tireur' => 'danger',
                        'milieu' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('archived_at')
                    ->label(__('sport.archived_at'))
                    ->dateTime('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('auto_delete_at')
                    ->label(__('sport.auto_delete_at'))
                    ->getStateUsing(fn (Member $record) => $record->archived_at?->addYear())
                    ->dateTime('d/m/Y')
                    ->color('danger'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('restore')
                    ->label(__('sport.restore'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.restore_member'))
                    ->modalDescription(__('sport.restore_member_confirmation'))
                    ->action(fn (Member $record) => $record->restore()),
            ])
            ->bulkActions([
                // Pas de suppression en masse pour les utilisateurs
            ])
            ->defaultSort('archived_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAncienMembers::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id())
            ->archived(); // Uniquement les membres archivés
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false; // Les utilisateurs ne peuvent pas supprimer les anciens membres
    }
}

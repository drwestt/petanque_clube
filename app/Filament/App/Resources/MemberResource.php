<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\MemberResource\Pages;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('sport.members');
    }

    public static function getModelLabel(): string
    {
        return __('sport.member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sport.members');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make(__('sport.member'))
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('sport.personal_info'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('first_name')
                                            ->label(__('sport.first_name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('last_name')
                                            ->label(__('sport.last_name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('email')
                                            ->label(__('sport.email'))
                                            ->email()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('phone')
                                            ->label(__('sport.phone'))
                                            ->tel()
                                            ->maxLength(255),
                                        Forms\Components\DatePicker::make('birth_date')
                                            ->label(__('sport.birth_date'))
                                            ->displayFormat('d/m/Y'),
                                        Forms\Components\Select::make('gender')
                                            ->label(__('sport.gender'))
                                            ->options([
                                                'male' => __('sport.male'),
                                                'female' => __('sport.female'),
                                                'other' => __('sport.other'),
                                            ]),
                                    ]),
                                Forms\Components\Textarea::make('address')
                                    ->label(__('sport.address'))
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('emergency_contact')
                                            ->label(__('sport.emergency_contact'))
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('emergency_phone')
                                            ->label(__('sport.emergency_phone'))
                                            ->tel()
                                            ->maxLength(255),
                                    ]),
                                Forms\Components\FileUpload::make('photo')
                                    ->label(__('sport.photo'))
                                    ->image()
                                    ->directory('members')
                                    ->imageResizeMode('cover')
                                    ->imageCropAspectRatio('1:1')
                                    ->imageResizeTargetWidth('200')
                                    ->imageResizeTargetHeight('200'),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.petanque'))
                            ->icon('heroicon-o-trophy')
                            ->schema([
                                Forms\Components\Hidden::make('sport')
                                    ->default('petanque'),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('position')
                                            ->label(__('sport.position'))
                                            ->options(Member::getPositions()),
                                        Forms\Components\Select::make('level')
                                            ->label(__('sport.level'))
                                            ->options([
                                                'beginner' => __('sport.beginner'),
                                                'intermediate' => __('sport.intermediate'),
                                                'advanced' => __('sport.advanced'),
                                                'pro' => __('sport.professional'),
                                            ]),
                                        Forms\Components\DatePicker::make('joined_at')
                                            ->label(__('sport.joined_at'))
                                            ->displayFormat('d/m/Y')
                                            ->default(now()),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.license'))
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Forms\Components\Toggle::make('is_licensed')
                                    ->label(__('sport.licensed'))
                                    ->live(),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('license_number')
                                            ->label(__('sport.license_number'))
                                            ->maxLength(255)
                                            ->visible(fn (Forms\Get $get): bool => $get('is_licensed')),
                                        Forms\Components\DatePicker::make('license_expiry')
                                            ->label(__('sport.license_expiry'))
                                            ->displayFormat('d/m/Y')
                                            ->default(fn () => now()->endOfYear())
                                            ->visible(fn (Forms\Get $get): bool => $get('is_licensed')),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.equipment'))
                            ->icon('heroicon-o-key')
                            ->schema([
                                Forms\Components\Select::make('locker_id')
                                    ->label(__('sport.locker'))
                                    ->options(function (?Member $record) {
                                        $query = \App\Models\Locker::where('user_id', auth()->id())
                                            ->where(function ($q) use ($record) {
                                                $q->whereNull('member_id');
                                                if ($record) {
                                                    $q->orWhere('member_id', $record->id);
                                                }
                                            });

                                        return $query->pluck('number', 'id');
                                    })
                                    ->placeholder(__('sport.no_locker'))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                        if ($state) {
                                            $locker = \App\Models\Locker::find($state);
                                            $set('has_locker', true);
                                            $set('locker_number', $locker?->number);
                                        } else {
                                            $set('has_locker', false);
                                            $set('locker_number', null);
                                        }
                                    }),
                                Forms\Components\Hidden::make('has_locker')
                                    ->default(false),
                                Forms\Components\Hidden::make('locker_number'),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Toggle::make('has_member_card')
                                            ->label(__('sport.has_member_card'))
                                            ->default(false)
                                            ->live(),
                                        Forms\Components\TextInput::make('card_number')
                                            ->label(__('sport.card_number'))
                                            ->maxLength(50)
                                            ->visible(fn (Forms\Get $get): bool => $get('has_member_card')),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.performance'))
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('rating')
                                            ->label(__('sport.rating'))
                                            ->numeric()
                                            ->default(0),
                                        Forms\Components\TextInput::make('games_played')
                                            ->label(__('sport.games_played'))
                                            ->numeric()
                                            ->default(0),
                                        Forms\Components\TextInput::make('games_won')
                                            ->label(__('sport.games_won'))
                                            ->numeric()
                                            ->default(0),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('sport.notes'))
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label(__('sport.is_active'))
                                    ->default(true),
                                Forms\Components\Textarea::make('notes')
                                    ->label(__('sport.notes'))
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('sport.phone'))
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_licensed')
                    ->label(__('sport.licensed'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('rating')
                    ->label(__('sport.rating'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('win_rate')
                    ->label(__('sport.win_rate'))
                    ->suffix('%')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw("CASE WHEN games_played > 0 THEN (games_won * 100.0 / games_played) ELSE 0 END {$direction}");
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('sport.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('sport.created_at'))
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('position')
                    ->label(__('sport.position'))
                    ->options(Member::getPositions()),
                Tables\Filters\SelectFilter::make('level')
                    ->label(__('sport.level'))
                    ->options([
                        'beginner' => __('sport.beginner'),
                        'intermediate' => __('sport.intermediate'),
                        'advanced' => __('sport.advanced'),
                        'pro' => __('sport.professional'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_licensed')
                    ->label(__('sport.licensed')),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('sport.active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('archive')
                    ->label(__('sport.archive'))
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.archive_member'))
                    ->modalDescription(__('sport.archive_member_confirmation'))
                    ->action(fn (Member $record) => $record->archive()),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('archive')
                    ->label(__('sport.archive'))
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('sport.archive_members'))
                    ->modalDescription(__('sport.archive_members_confirmation'))
                    ->action(fn ($records) => $records->each->archive())
                    ->deselectRecordsAfterCompletion(),
            ])
            ->headerActions([
                Action::make('statistics')
                    ->label(__('sport.statistics'))
                    ->icon('heroicon-o-chart-bar')
                    ->color('info')
                    ->modalHeading(__('sport.member_statistics'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('sport.close'))
                    ->modalContent(function () {
                        $members = Member::where('user_id', auth()->id())->get();

                        // Stats globales
                        $totalMembers = $members->count();
                        $activeMembers = $members->where('is_active', true)->count();
                        $licensedMembers = $members->where('is_licensed', true)->count();
                        $totalGamesPlayed = $members->sum('games_played');
                        $totalGamesWon = $members->sum('games_won');
                        $avgRating = $members->avg('rating') ?? 0;

                        // Stats par niveau
                        $statsByLevel = $members->groupBy('level')->map(function ($group, $level) {
                            return [
                                'level' => $level ?: 'non_defini',
                                'count' => $group->count(),
                                'games_played' => $group->sum('games_played'),
                                'games_won' => $group->sum('games_won'),
                                'avg_rating' => round($group->avg('rating') ?? 0, 1),
                                'win_rate' => $group->sum('games_played') > 0
                                    ? round(($group->sum('games_won') / $group->sum('games_played')) * 100, 1)
                                    : 0,
                            ];
                        })->sortBy('level')->values();

                        // Stats par genre
                        $statsByGender = $members->groupBy('gender')->map(function ($group, $gender) {
                            return [
                                'gender' => $gender ?: 'non_defini',
                                'count' => $group->count(),
                                'avg_rating' => round($group->avg('rating') ?? 0, 1),
                            ];
                        })->values();

                        return view('filament.app.components.member-statistics', [
                            'totalMembers' => $totalMembers,
                            'activeMembers' => $activeMembers,
                            'licensedMembers' => $licensedMembers,
                            'totalGamesPlayed' => $totalGamesPlayed,
                            'totalGamesWon' => $totalGamesWon,
                            'avgRating' => round($avgRating, 1),
                            'statsByLevel' => $statsByLevel,
                            'statsByGender' => $statsByGender,
                        ]);
                    }),
                Action::make('export_pdf')
                    ->label(__('sport.export_pdf'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->form([
                        Forms\Components\Section::make(__('sport.applied_filters'))
                            ->description(__('sport.export_members_pdf'))
                            ->schema([
                                Forms\Components\Select::make('position')
                                    ->label(__('sport.position'))
                                    ->options(array_merge(['' => __('sport.all')], Member::getPositions())),
                                Forms\Components\Select::make('is_licensed')
                                    ->label(__('sport.licensed'))
                                    ->options([
                                        '' => __('sport.all'),
                                        '1' => __('sport.yes'),
                                        '0' => __('sport.no'),
                                    ]),
                                Forms\Components\Select::make('is_active')
                                    ->label(__('sport.active'))
                                    ->options([
                                        '' => __('sport.all'),
                                        '1' => __('sport.yes'),
                                        '0' => __('sport.no'),
                                    ]),
                                Forms\Components\Select::make('level')
                                    ->label(__('sport.level'))
                                    ->options([
                                        '' => __('sport.all'),
                                        'beginner' => __('sport.beginner'),
                                        'intermediate' => __('sport.intermediate'),
                                        'advanced' => __('sport.advanced'),
                                        'pro' => __('sport.professional'),
                                    ]),
                                Forms\Components\Select::make('gender')
                                    ->label(__('sport.gender'))
                                    ->options([
                                        '' => __('sport.all'),
                                        'male' => __('sport.male'),
                                        'female' => __('sport.female'),
                                        'other' => __('sport.other'),
                                    ]),
                            ])->columns(2),
                        Forms\Components\Section::make(__('sport.columns_to_display'))
                            ->schema([
                                Forms\Components\CheckboxList::make('columns')
                                    ->label(__('sport.select_columns'))
                                    ->options([
                                        'name' => __('sport.name'),
                                        'email' => __('sport.email'),
                                        'phone' => __('sport.phone'),
                                        'position' => __('sport.position'),
                                        'level' => __('sport.level'),
                                        'licensed' => __('sport.licensed'),
                                        'license_number' => __('sport.license_number'),
                                        'rating' => __('sport.rating'),
                                        'active' => __('sport.active'),
                                        'birth_date' => __('sport.birth_date'),
                                        'gender' => __('sport.gender'),
                                        'address' => __('sport.address'),
                                        'joined_at' => __('sport.joined_at'),
                                    ])
                                    ->default(['name', 'phone', 'position', 'level', 'licensed', 'license_number', 'rating', 'active'])
                                    ->columns(3),
                            ]),
                    ])
                    ->action(function (array $data) {
                        $params = array_filter($data, fn ($v) => $v !== '' && $v !== null && $v !== []);
                        if (isset($params['columns'])) {
                            $params['columns'] = implode(',', $params['columns']);
                        }
                        $url = route('members.export-pdf', $params);

                        return redirect($url);
                    }),
            ])
            ->defaultSort('first_name');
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
            'index' => Pages\ListMembers::route('/'),
            'create' => Pages\CreateMember::route('/create'),
            'edit' => Pages\EditMember::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id())
            ->active(); // Exclure les membres archivés
    }
}

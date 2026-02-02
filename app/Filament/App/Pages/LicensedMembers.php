<?php

namespace App\Filament\App\Pages;

use App\Models\Member;
use App\Models\Season;
use App\Models\Subscription;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LicensedMembers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static string $view = 'filament.app.pages.licensed-members';

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('sport.licensed_members');
    }

    public function getTitle(): string
    {
        return __('sport.licensed_members');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Member::query()
                    ->where('user_id', auth()->id())
                    ->where('is_licensed', true)
            )
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name='.urlencode($record->full_name).'&color=7F9CF5&background=EBF4FF'),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Membre')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['first_name']),
                Tables\Columns\TextColumn::make('license_number')
                    ->label('N° Licence actuel')
                    ->placeholder('Non défini'),
                Tables\Columns\TextColumn::make('license_expiry')
                    ->label('Expiration')
                    ->date('d/m/Y')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('licensed_seasons')
                    ->label('Saisons licenciées')
                    ->getStateUsing(function (Member $record) {
                        $seasons = Subscription::where('member_id', $record->id)
                            ->where('includes_license', true)
                            ->with('season')
                            ->get()
                            ->pluck('season.name')
                            ->filter()
                            ->toArray();

                        return implode(', ', $seasons);
                    })
                    ->wrap(),
                Tables\Columns\TextColumn::make('sport')
                    ->label('Sport')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'basketball' => 'Basketball',
                        'petanque' => 'Pétanque',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'basketball' => 'warning',
                        'petanque' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('season')
                    ->label('Saison')
                    ->options(function () {
                        return Season::where('user_id', auth()->id())
                            ->orderBy('start_date', 'desc')
                            ->pluck('name', 'id');
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if ($data['value']) {
                            return $query->whereHas('subscriptions', function (Builder $q) use ($data) {
                                $q->where('season_id', $data['value'])
                                    ->where('includes_license', true);
                            });
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('sport')
                    ->options([
                        'basketball' => 'Basketball',
                        'petanque' => 'Pétanque',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Actif'),
            ])
            ->actions([
                Tables\Actions\Action::make('view_history')
                    ->label('Historique')
                    ->icon('heroicon-o-clock')
                    ->modalHeading(fn (Member $record) => "Historique licences - {$record->full_name}")
                    ->modalContent(fn (Member $record) => view('filament.app.pages.license-history-modal', [
                        'subscriptions' => Subscription::where('member_id', $record->id)
                            ->where('includes_license', true)
                            ->with('season')
                            ->orderByDesc('created_at')
                            ->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
            ])
            ->defaultSort('first_name');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_id',
        'name',
        'team_number',
        'poule_number',
        'has_paid',
        'amount_paid',
        'payment_method',
        'wins',
        'losses',
        'points_for',
        'points_against',
        'is_eliminated',
        'final_rank',
    ];

    protected $casts = [
        'has_paid' => 'boolean',
        'amount_paid' => 'decimal:2',
        'is_eliminated' => 'boolean',
    ];

    // Relations
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(CompetitionTeamMember::class);
    }

    public function matchesAsTeam1(): HasMany
    {
        return $this->hasMany(CompetitionMatch::class, 'team1_id');
    }

    public function matchesAsTeam2(): HasMany
    {
        return $this->hasMany(CompetitionMatch::class, 'team2_id');
    }

    public function wonMatches(): HasMany
    {
        return $this->hasMany(CompetitionMatch::class, 'winner_team_id');
    }

    // Accessors
    public function getDisplayNameAttribute(): string
    {
        if ($this->name) {
            return $this->name;
        }

        $memberNames = $this->members->map(fn ($m) => $m->display_name)->implode(' / ');

        return $memberNames ?: "Équipe {$this->team_number}";
    }

    public function getTotalRatingAttribute(): int
    {
        return $this->members->sum(fn ($m) => $m->rating);
    }

    public function getAverageRatingAttribute(): float
    {
        $count = $this->members->count();

        return $count > 0 ? $this->total_rating / $count : 0;
    }

    public function getPointsDifferenceAttribute(): int
    {
        return $this->points_for - $this->points_against;
    }

    public function getTotalRegistrationFeeAttribute(): float
    {
        $teamSize = $this->competition->format->teamSize();

        return $this->competition->registration_fee * $teamSize;
    }

    public function getRemainingFeeAttribute(): float
    {
        return max(0, $this->total_registration_fee - $this->amount_paid);
    }

    public function getMatchesPlayedAttribute(): int
    {
        return $this->wins + $this->losses;
    }

    public function getWinRateAttribute(): float
    {
        $played = $this->matches_played;

        return $played > 0 ? round(($this->wins / $played) * 100, 1) : 0;
    }

    // Méthodes
    public function recordWin(int $pointsFor, int $pointsAgainst): void
    {
        $this->increment('wins');
        $this->increment('points_for', $pointsFor);
        $this->increment('points_against', $pointsAgainst);
    }

    public function recordLoss(int $pointsFor, int $pointsAgainst): void
    {
        $this->increment('losses');
        $this->increment('points_for', $pointsFor);
        $this->increment('points_against', $pointsAgainst);
    }

    public function recordPayment(float $amount, ?string $method = null): void
    {
        $this->update([
            'amount_paid' => $this->amount_paid + $amount,
            'payment_method' => $method ?? $this->payment_method,
            'has_paid' => ($this->amount_paid + $amount) >= $this->total_registration_fee,
        ]);
    }

    public static function paymentMethods(): array
    {
        return [
            'cash' => __('sport.cash'),
            'card' => __('sport.card'),
            'transfer' => __('sport.transfer'),
            'check' => __('sport.check'),
        ];
    }
}

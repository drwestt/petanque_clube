<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'games_played' => 'integer',
        'games_won' => 'integer',
        'games_lost' => 'integer',
        'rating' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'team_members')
            ->withPivot('is_captain')
            ->withTimestamps();
    }

    /**
     * Get team captain
     */
    public function captain()
    {
        return $this->members()->wherePivot('is_captain', true)->first();
    }

    /**
     * Get members display name
     */
    public function getMembersDisplayAttribute(): string
    {
        return $this->members->pluck('full_name')->implode(', ');
    }

    /**
     * Get format label
     */
    public function getFormatLabelAttribute(): string
    {
        return match ($this->format) {
            'tete_a_tete' => __('sport.format_tete_a_tete'),
            'doublette' => __('sport.format_doublette_choisi'),
            'triplette' => __('sport.format_triplette_choisi'),
            default => $this->format,
        };
    }

    /**
     * Get team size based on format
     */
    public function getTeamSizeAttribute(): int
    {
        return match ($this->format) {
            'tete_a_tete' => 1,
            'doublette' => 2,
            'triplette' => 3,
            default => 2,
        };
    }

    /**
     * Get win rate
     */
    public function getWinRateAttribute(): float
    {
        if ($this->games_played === 0) {
            return 0;
        }

        return round(($this->games_won / $this->games_played) * 100, 1);
    }

    /**
     * Calculate team rating from members
     */
    public function calculateRating(): float
    {
        $totalRating = $this->members->sum('rating');
        $count = $this->members->count();

        return $count > 0 ? round($totalRating / $count, 2) : 0;
    }

    /**
     * Update team stats after a match
     */
    public function recordMatch(bool $won, int $pointsFor = 0, int $pointsAgainst = 0): void
    {
        $this->increment('games_played');

        if ($won) {
            $this->increment('games_won');
        } else {
            $this->increment('games_lost');
        }

        // Update rating based on performance
        $this->rating = $this->calculateRating();
        $this->save();
    }

    /**
     * Format options
     */
    public static function formatOptions(): array
    {
        return [
            'tete_a_tete' => __('sport.format_tete_a_tete'),
            'doublette' => __('sport.format_doublette_choisi'),
            'triplette' => __('sport.format_triplette_choisi'),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionMatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_id',
        'team1_id',
        'team2_id',
        'round',
        'match_number',
        'phase',
        'poule_number',
        'team1_score',
        'team2_score',
        'winner_team_id',
        'status',
        'terrain',
        'terrain_id',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Relations
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function team1(): BelongsTo
    {
        return $this->belongsTo(CompetitionTeam::class, 'team1_id');
    }

    public function team2(): BelongsTo
    {
        return $this->belongsTo(CompetitionTeam::class, 'team2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(CompetitionTeam::class, 'winner_team_id');
    }

    public function terrainModel(): BelongsTo
    {
        return $this->belongsTo(Terrain::class, 'terrain_id');
    }

    // Accessors
    public function getDisplayNameAttribute(): string
    {
        return "{$this->team1->display_name} vs {$this->team2->display_name}";
    }

    public function getScoreDisplayAttribute(): string
    {
        if ($this->status !== 'completed') {
            return '-';
        }

        return "{$this->team1_score} - {$this->team2_score}";
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }

    public function getIsInProgressAttribute(): bool
    {
        return $this->status === 'in_progress';
    }

    public function getPhaseDisplayAttribute(): string
    {
        $phase = match ($this->phase) {
            'poules' => __('sport.phase_poules'),
            '16eme' => __('sport.phase_16'),
            '8eme' => __('sport.phase_8'),
            'quart' => __('sport.phase_quart'),
            'demi' => __('sport.phase_demi'),
            'petite_finale' => __('sport.phase_petite_finale'),
            'finale' => __('sport.phase_finale'),
            default => $this->phase ?? __('sport.phase_round', ['round' => $this->round]),
        };

        // Add poule number if applicable
        if ($this->phase === 'poules' && $this->poule_number) {
            return __('sport.poule').' '.$this->poule_number;
        }

        return $phase;
    }

    // Méthodes
    public function start(): void
    {
        $this->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    public function complete(int $team1Score, int $team2Score): void
    {
        $winnerId = $team1Score > $team2Score ? $this->team1_id : $this->team2_id;

        $this->completeWithWinner($team1Score, $team2Score, $winnerId);
    }

    public function completeWithWinner(int $team1Score, int $team2Score, int $winnerId): void
    {
        $this->update([
            'team1_score' => $team1Score,
            'team2_score' => $team2Score,
            'winner_team_id' => $winnerId,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Mettre à jour les stats des équipes
        $this->team1->refresh();
        $this->team2->refresh();

        // Ne pas comptabiliser les matchs BYE
        $isByeMatch = $this->isByeMatch();

        if ($winnerId === $this->team1_id) {
            $this->team1->recordWin($team1Score, $team2Score);
            $this->team2->recordLoss($team2Score, $team1Score);

            // Mettre à jour les stats des membres (sauf match BYE)
            if (! $isByeMatch) {
                $this->updateMemberStats($this->team1, true);
                $this->updateMemberStats($this->team2, false);
            }
        } else {
            $this->team2->recordWin($team2Score, $team1Score);
            $this->team1->recordLoss($team1Score, $team2Score);

            // Mettre à jour les stats des membres (sauf match BYE)
            if (! $isByeMatch) {
                $this->updateMemberStats($this->team2, true);
                $this->updateMemberStats($this->team1, false);
            }
        }
    }

    /**
     * Vérifier si c'est un match BYE (impair)
     */
    public function isByeMatch(): bool
    {
        $team1Name = $this->team1->name ?? '';
        $team2Name = $this->team2->name ?? '';

        return $team1Name === 'BYE' || $team2Name === 'BYE';
    }

    /**
     * Mettre à jour les stats des membres d'une équipe
     */
    protected function updateMemberStats(CompetitionTeam $team, bool $isWinner): void
    {
        $pointsPerWin = $this->competition->user->points_per_win ?? 10;

        foreach ($team->members as $teamMember) {
            // Seulement pour les vrais membres (pas les externes)
            if ($teamMember->member_id && $teamMember->member) {
                $member = $teamMember->member;
                $member->increment('games_played');

                if ($isWinner) {
                    $member->increment('games_won');
                    $member->increment('rating', $pointsPerWin);
                }
            }
        }
    }

    public function resetScore(): void
    {
        // Annuler les stats si le match était terminé
        if ($this->is_completed && $this->winner_team_id) {
            $team1 = $this->team1;
            $team2 = $this->team2;
            $isByeMatch = $this->isByeMatch();

            if ($this->winner_team_id === $this->team1_id) {
                $team1->decrement('wins');
                $team1->decrement('points_for', $this->team1_score ?? 0);
                $team1->decrement('points_against', $this->team2_score ?? 0);
                $team2->decrement('losses');
                $team2->decrement('points_for', $this->team2_score ?? 0);
                $team2->decrement('points_against', $this->team1_score ?? 0);

                // Annuler les stats des membres (sauf match BYE)
                if (! $isByeMatch) {
                    $this->revertMemberStats($team1, true);
                    $this->revertMemberStats($team2, false);
                }
            } else {
                $team2->decrement('wins');
                $team2->decrement('points_for', $this->team2_score ?? 0);
                $team2->decrement('points_against', $this->team1_score ?? 0);
                $team1->decrement('losses');
                $team1->decrement('points_for', $this->team1_score ?? 0);
                $team1->decrement('points_against', $this->team2_score ?? 0);

                // Annuler les stats des membres (sauf match BYE)
                if (! $isByeMatch) {
                    $this->revertMemberStats($team2, true);
                    $this->revertMemberStats($team1, false);
                }
            }
        }

        $this->update([
            'team1_score' => null,
            'team2_score' => null,
            'winner_team_id' => null,
            'status' => 'pending',
            'started_at' => null,
            'completed_at' => null,
        ]);
    }

    /**
     * Annuler les stats des membres d'une équipe
     */
    protected function revertMemberStats(CompetitionTeam $team, bool $wasWinner): void
    {
        $pointsPerWin = $this->competition->user->points_per_win ?? 10;

        foreach ($team->members as $teamMember) {
            // Seulement pour les vrais membres (pas les externes)
            if ($teamMember->member_id && $teamMember->member) {
                $member = $teamMember->member;
                $member->decrement('games_played');

                if ($wasWinner) {
                    $member->decrement('games_won');
                    $member->decrement('rating', $pointsPerWin);
                }
            }
        }
    }

    public static function phases(): array
    {
        return [
            'poules' => __('sport.phase_poules'),
            '16eme' => __('sport.phase_16'),
            '8eme' => __('sport.phase_8'),
            'quart' => __('sport.phase_quart'),
            'demi' => __('sport.phase_demi'),
            'petite_finale' => __('sport.phase_petite_finale'),
            'finale' => __('sport.phase_finale'),
        ];
    }
}

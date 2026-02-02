<?php

namespace App\Models;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\CompetitionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'format',
        'status',
        'registration_fee',
        'date',
        'start_time',
        'location',
        'max_teams',
        'poules_count',
        'description',
        'rules',
    ];

    protected $casts = [
        'type' => CompetitionType::class,
        'format' => CompetitionFormat::class,
        'status' => CompetitionStatus::class,
        'registration_fee' => 'decimal:2',
        'date' => 'date',
        'start_time' => 'datetime:H:i',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(CompetitionTeam::class)->orderBy('team_number');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(CompetitionMatch::class)->orderBy('round')->orderBy('match_number');
    }

    /**
     * Participants individuels (pour les compétitions en mode mêlée)
     */
    public function participants(): HasMany
    {
        return $this->hasMany(CompetitionParticipant::class);
    }

    // Accessors
    public function getTeamSizeAttribute(): int
    {
        return $this->format->teamSize();
    }

    public function getIsMeleeAttribute(): bool
    {
        return $this->format->isMelee();
    }

    public function getIsMixteAttribute(): bool
    {
        return $this->format->isMixte();
    }

    public function getTotalParticipantsAttribute(): int
    {
        return $this->teams->sum(fn ($team) => $team->members->count());
    }

    public function getTotalCollectedAttribute(): float
    {
        return $this->teams->sum('amount_paid');
    }

    public function getUnpaidTeamsAttribute()
    {
        return $this->teams->filter(fn ($team) => ! $team->has_paid);
    }

    public function getUnpaidCountAttribute(): int
    {
        return $this->unpaid_teams->count();
    }

    // Méthodes
    public function canStartRegistration(): bool
    {
        return $this->status === CompetitionStatus::DRAFT;
    }

    public function canStartCompetition(): bool
    {
        if ($this->status !== CompetitionStatus::REGISTRATION) {
            return false;
        }

        // Pour les mêlées, vérifier qu'on a assez de participants pour former au moins 2 équipes
        if ($this->is_melee) {
            $minParticipants = $this->team_size * 2;

            return $this->participants()->count() >= $minParticipants;
        }

        // Pour les formats "choisi", vérifier qu'on a au moins 2 équipes
        $minTeams = 2;

        return $this->teams->count() >= $minTeams;
    }

    public function canComplete(): bool
    {
        return $this->status === CompetitionStatus::IN_PROGRESS;
    }

    public function startRegistration(): void
    {
        if ($this->canStartRegistration()) {
            $this->update(['status' => CompetitionStatus::REGISTRATION]);
        }
    }

    public function startCompetition(?int $poulesCount = null, bool $autoGenerateTeams = true): void
    {
        if ($this->canStartCompetition()) {
            // Si c'est une mêlée et génération auto, créer les équipes équilibrées
            if ($this->is_melee && $autoGenerateTeams) {
                $this->generateMeleeTeams();
            }

            // Stocker le nombre de poules si spécifié
            if ($poulesCount) {
                $this->update(['poules_count' => $poulesCount]);
            }

            $this->update(['status' => CompetitionStatus::IN_PROGRESS]);
        }
    }

    /**
     * Générer les poules automatiquement (équipes équilibrées par score)
     */
    public function generatePoules(?int $poulesCount = null): void
    {
        $teams = $this->teams()->get();
        $numTeams = $teams->count();

        if ($numTeams < 2) {
            return;
        }

        // Déterminer le nombre de poules
        $poulesCount = $poulesCount ?? $this->poules_count ?? $this->suggestedPoulesCount();

        if ($poulesCount < 1) {
            $poulesCount = 1;
        }

        // Sauvegarder le nombre de poules
        $this->update(['poules_count' => $poulesCount]);

        // Trier les équipes par score total (serpentin)
        $sortedTeams = $teams->sortByDesc(fn ($team) => $team->total_rating)->values();

        // Algorithme serpentin pour équilibrer les poules
        $pouleIndex = 0;
        $direction = 1;

        foreach ($sortedTeams as $team) {
            $team->update(['poule_number' => $pouleIndex + 1]);

            $pouleIndex += $direction;

            if ($pouleIndex >= $poulesCount) {
                $pouleIndex = $poulesCount - 1;
                $direction = -1;
            } elseif ($pouleIndex < 0) {
                $pouleIndex = 0;
                $direction = 1;
            }
        }
    }

    /**
     * Suggérer un nombre de poules basé sur le nombre d'équipes
     */
    public function suggestedPoulesCount(): int
    {
        $numTeams = $this->teams()->count();

        // Suggestion: 3-4 équipes par poule
        if ($numTeams <= 4) {
            return 1;
        } elseif ($numTeams <= 8) {
            return 2;
        } elseif ($numTeams <= 12) {
            return 3;
        } elseif ($numTeams <= 16) {
            return 4;
        } elseif ($numTeams <= 24) {
            return 6;
        } else {
            return (int) ceil($numTeams / 4);
        }
    }

    /**
     * Obtenir les équipes par poule
     */
    public function getTeamsByPoule(): array
    {
        $poules = [];

        // Utiliser une requête fraîche au lieu de la relation en cache
        $teams = $this->teams()->get();

        foreach ($teams as $team) {
            $pouleNumber = $team->poule_number;
            if ($pouleNumber === null) {
                continue; // Ignorer les équipes non assignées à une poule
            }
            if (! isset($poules[$pouleNumber])) {
                $poules[$pouleNumber] = [];
            }
            $poules[$pouleNumber][] = $team;
        }

        ksort($poules);

        return $poules;
    }

    public function complete(): void
    {
        if ($this->canComplete()) {
            // Calculer les classements finaux
            $this->calculateFinalRanks();

            // Mettre à jour les stats des membres
            $this->updateMemberStats();

            $this->update(['status' => CompetitionStatus::COMPLETED]);
        }
    }

    public function archive(): CompetitionHistory
    {
        // Créer l'historique
        $history = CompetitionHistory::create([
            'user_id' => $this->user_id,
            'name' => $this->name,
            'type' => $this->type->value,
            'format' => $this->format->value,
            'date' => $this->date ?? now(),
            'total_teams' => $this->teams->count(),
            'total_participants' => $this->total_participants,
            'total_collected' => $this->total_collected,
            'podium' => $this->getPodium(),
            'full_results' => $this->getFullResults(),
        ]);

        // Supprimer le concours actuel
        $this->delete();

        return $history;
    }

    public function generateMeleeTeams(): void
    {
        // Récupérer tous les participants individuels depuis la table competition_participants
        $registeredParticipants = $this->participants()->with('member')->get();

        $participants = [];
        foreach ($registeredParticipants as $participant) {
            $participants[] = [
                'id' => $participant->id,
                'member_id' => $participant->member_id,
                'external_first_name' => $participant->external_first_name,
                'external_last_name' => $participant->external_last_name,
                'external_position' => $participant->external_position,
                'external_rating' => $participant->external_rating,
                'external_gender' => $participant->external_gender,
                'rating' => $participant->rating,
                'gender' => $participant->gender,
                'position' => $participant->position,
                'has_paid' => $participant->has_paid,
                'amount_paid' => $participant->amount_paid,
            ];
        }

        // Trier par performance (rating décroissant)
        usort($participants, fn ($a, $b) => $b['rating'] <=> $a['rating']);

        // Si mixte, séparer par genre et équilibrer
        if ($this->is_mixte) {
            $males = array_filter($participants, fn ($p) => $p['gender'] === 'male');
            $females = array_filter($participants, fn ($p) => $p['gender'] !== 'male');
            $participants = $this->balanceMixteTeams(array_values($males), array_values($females));
        } else {
            $participants = $this->balanceTeamsByPerformance($participants);
        }

        // Supprimer les anciennes équipes (si existantes)
        $this->teams()->delete();

        // Créer les nouvelles équipes équilibrées
        $teamSize = $this->team_size;
        $teamNumber = 1;

        foreach (array_chunk($participants, $teamSize) as $teamMembers) {
            if (count($teamMembers) < $teamSize) {
                continue; // Ignorer les équipes incomplètes
            }

            // Calculer le total payé par l'équipe
            $totalPaid = array_sum(array_column($teamMembers, 'amount_paid'));
            $allPaid = count(array_filter($teamMembers, fn ($m) => $m['has_paid'])) === count($teamMembers);

            $team = $this->teams()->create([
                'team_number' => $teamNumber,
                'has_paid' => $allPaid,
                'amount_paid' => $totalPaid,
            ]);

            foreach ($teamMembers as $index => $member) {
                $team->members()->create([
                    'member_id' => $member['member_id'],
                    'external_first_name' => $member['external_first_name'],
                    'external_last_name' => $member['external_last_name'],
                    'external_position' => $member['external_position'],
                    'external_rating' => $member['external_rating'],
                    'external_gender' => $member['external_gender'],
                    'is_captain' => $index === 0,
                ]);

                // Mettre à jour le participant avec l'équipe assignée
                if (isset($member['id'])) {
                    CompetitionParticipant::where('id', $member['id'])
                        ->update(['assigned_team_id' => $team->id]);
                }
            }

            $teamNumber++;
        }
    }

    protected function balanceTeamsByPerformance(array $participants): array
    {
        // Algorithme serpentin pour équilibrer les équipes
        $teamSize = $this->team_size;
        $numTeams = intval(count($participants) / $teamSize);
        $teams = array_fill(0, $numTeams, []);

        $direction = 1;
        $teamIndex = 0;

        foreach ($participants as $participant) {
            $teams[$teamIndex][] = $participant;

            if (count($teams[$teamIndex]) < $teamSize) {
                continue;
            }

            $teamIndex += $direction;

            if ($teamIndex >= $numTeams) {
                $teamIndex = $numTeams - 1;
                $direction = -1;
            } elseif ($teamIndex < 0) {
                $teamIndex = 0;
                $direction = 1;
            }
        }

        // Aplatir les équipes
        $result = [];
        foreach ($teams as $team) {
            foreach ($team as $member) {
                $result[] = $member;
            }
        }

        return $result;
    }

    protected function balanceMixteTeams(array $males, array $females): array
    {
        $teamSize = $this->team_size;
        $result = [];

        // Trier par rating décroissant
        usort($males, fn ($a, $b) => $b['rating'] <=> $a['rating']);
        usort($females, fn ($a, $b) => $b['rating'] <=> $a['rating']);

        $maleIndex = 0;
        $femaleIndex = 0;

        // Pour triplette mixte: 2 hommes + 1 femme par équipe
        // Pour doublette mixte: 1 homme + 1 femme par équipe
        if ($teamSize === 3) {
            // Triplette mixte: 2 hommes + 1 femme
            while ($maleIndex + 1 < count($males) && $femaleIndex < count($females)) {
                // Ajouter 2 hommes
                $result[] = $males[$maleIndex++];
                $result[] = $males[$maleIndex++];
                // Ajouter 1 femme
                $result[] = $females[$femaleIndex++];
            }
        } else {
            // Doublette mixte: 1 homme + 1 femme
            while ($maleIndex < count($males) && $femaleIndex < count($females)) {
                $result[] = $males[$maleIndex++];
                $result[] = $females[$femaleIndex++];
            }
        }

        return $result;
    }

    protected function calculateFinalRanks(): void
    {
        $teams = $this->teams()
            ->orderByDesc('wins')
            ->orderByDesc(\DB::raw('points_for - points_against'))
            ->orderByDesc('points_for')
            ->get();

        $rank = 1;
        foreach ($teams as $team) {
            $team->update(['final_rank' => $rank++]);
        }
    }

    protected function updateMemberStats(): void
    {
        foreach ($this->teams as $team) {
            foreach ($team->members as $teamMember) {
                if ($teamMember->member_id) {
                    $member = $teamMember->member;
                    $member->increment('games_played', $team->wins + $team->losses);
                    $member->increment('games_won', $team->wins);
                    $member->increment('games_lost', $team->losses);
                }
            }
        }
    }

    protected function getPodium(): array
    {
        $podium = [];
        $rankedTeams = $this->teams()->whereNotNull('final_rank')->orderBy('final_rank')->limit(3)->get();

        foreach ($rankedTeams as $team) {
            $podium[] = [
                'rank' => $team->final_rank,
                'team_name' => $team->display_name,
                'members' => $team->members->map(fn ($m) => $m->display_name)->toArray(),
                'wins' => $team->wins,
                'losses' => $team->losses,
            ];
        }

        return $podium;
    }

    protected function getFullResults(): array
    {
        return [
            'competition' => [
                'name' => $this->name,
                'type' => $this->type->value,
                'format' => $this->format->value,
                'date' => $this->date?->format('Y-m-d'),
                'location' => $this->location,
                'registration_fee' => $this->registration_fee,
            ],
            'teams' => $this->teams->map(fn ($team) => [
                'number' => $team->team_number,
                'name' => $team->display_name,
                'members' => $team->members->map(fn ($m) => [
                    'name' => $m->display_name,
                    'position' => $m->position,
                    'rating' => $m->rating,
                ])->toArray(),
                'wins' => $team->wins,
                'losses' => $team->losses,
                'points_for' => $team->points_for,
                'points_against' => $team->points_against,
                'final_rank' => $team->final_rank,
            ])->toArray(),
            'matches' => $this->matches->map(fn ($match) => [
                'round' => $match->round,
                'phase' => $match->phase,
                'team1' => $match->team1->display_name,
                'team2' => $match->team2->display_name,
                'score' => "{$match->team1_score} - {$match->team2_score}",
                'winner' => $match->winner?->display_name,
            ])->toArray(),
        ];
    }
}

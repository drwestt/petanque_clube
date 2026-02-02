<?php

namespace Database\Factories;

use App\Models\Competition;
use App\Models\CompetitionMatch;
use App\Models\CompetitionTeam;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompetitionMatchFactory extends Factory
{
    protected $model = CompetitionMatch::class;

    public function definition(): array
    {
        return [
            'competition_id' => Competition::factory(),
            'team1_id' => CompetitionTeam::factory(),
            'team2_id' => CompetitionTeam::factory(),
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'poule_number' => 1,
            'team1_score' => null,
            'team2_score' => null,
            'winner_team_id' => null,
            'status' => 'pending',
            'terrain' => null,
            'terrain_id' => null,
            'started_at' => null,
            'completed_at' => null,
            'notes' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'team1_score' => null,
            'team2_score' => null,
            'winner_team_id' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    public function completed(int $team1Score = 13, int $team2Score = 8): static
    {
        return $this->state(function (array $attributes) use ($team1Score, $team2Score) {
            $winnerId = $team1Score > $team2Score ? $attributes['team1_id'] : $attributes['team2_id'];

            return [
                'status' => 'completed',
                'team1_score' => $team1Score,
                'team2_score' => $team2Score,
                'winner_team_id' => $winnerId,
                'completed_at' => now(),
            ];
        });
    }

    public function inRound(int $round): static
    {
        return $this->state(fn (array $attributes) => [
            'round' => $round,
        ]);
    }

    public function inPhase(string $phase): static
    {
        return $this->state(fn (array $attributes) => [
            'phase' => $phase,
        ]);
    }
}

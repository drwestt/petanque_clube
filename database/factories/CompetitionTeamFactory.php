<?php

namespace Database\Factories;

use App\Models\Competition;
use App\Models\CompetitionTeam;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompetitionTeamFactory extends Factory
{
    protected $model = CompetitionTeam::class;

    public function definition(): array
    {
        static $teamNumber = 0;
        $teamNumber++;

        return [
            'competition_id' => Competition::factory(),
            'name' => null,
            'team_number' => $teamNumber,
            'poule_number' => null,
            'has_paid' => fake()->boolean(70),
            'amount_paid' => 0,
            'payment_method' => null,
            'wins' => 0,
            'losses' => 0,
            'points_for' => 0,
            'points_against' => 0,
            'is_eliminated' => false,
            'final_rank' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_paid' => true,
            'amount_paid' => 10.00,
            'payment_method' => 'cash',
        ]);
    }

    public function inPoule(int $pouleNumber): static
    {
        return $this->state(fn (array $attributes) => [
            'poule_number' => $pouleNumber,
        ]);
    }

    public function withStats(int $wins, int $losses, int $pointsFor, int $pointsAgainst): static
    {
        return $this->state(fn (array $attributes) => [
            'wins' => $wins,
            'losses' => $losses,
            'points_for' => $pointsFor,
            'points_against' => $pointsAgainst,
        ]);
    }
}

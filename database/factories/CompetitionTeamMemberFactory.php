<?php

namespace Database\Factories;

use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamMember;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompetitionTeamMemberFactory extends Factory
{
    protected $model = CompetitionTeamMember::class;

    public function definition(): array
    {
        return [
            'competition_team_id' => CompetitionTeam::factory(),
            'member_id' => Member::factory(),
            'external_first_name' => null,
            'external_last_name' => null,
            'external_position' => null,
            'external_rating' => null,
            'external_gender' => null,
            'is_captain' => false,
        ];
    }

    public function captain(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_captain' => true,
        ]);
    }

    public function external(): static
    {
        return $this->state(fn (array $attributes) => [
            'member_id' => null,
            'external_first_name' => fake()->firstName(),
            'external_last_name' => fake()->lastName(),
            'external_position' => fake()->randomElement(['pointeur', 'tireur', 'milieu']),
            'external_rating' => fake()->numberBetween(0, 1000),
            'external_gender' => fake()->randomElement(['male', 'female']),
        ]);
    }
}

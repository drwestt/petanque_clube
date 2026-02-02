<?php

namespace Database\Factories;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\CompetitionType;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompetitionFactory extends Factory
{
    protected $model = Competition::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(3, true).' Tournament',
            'type' => fake()->randomElement(CompetitionType::cases()),
            'format' => fake()->randomElement(CompetitionFormat::cases()),
            'status' => CompetitionStatus::DRAFT,
            'registration_fee' => fake()->randomFloat(2, 5, 20),
            'date' => fake()->dateTimeBetween('now', '+3 months'),
            'start_time' => fake()->time('H:i'),
            'location' => fake()->city(),
            'max_teams' => fake()->numberBetween(8, 32),
            'poules_count' => null,
            'description' => fake()->optional()->sentence(),
            'rules' => fake()->optional()->paragraph(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::DRAFT,
        ]);
    }

    public function registration(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::REGISTRATION,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::IN_PROGRESS,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompetitionStatus::COMPLETED,
        ]);
    }

    public function doublette(): static
    {
        return $this->state(fn (array $attributes) => [
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
        ]);
    }

    public function doubletteMelee(): static
    {
        return $this->state(fn (array $attributes) => [
            'format' => CompetitionFormat::DOUBLETTE_MELEE,
        ]);
    }

    public function triplette(): static
    {
        return $this->state(fn (array $attributes) => [
            'format' => CompetitionFormat::TRIPLETTE_CHOISI,
        ]);
    }

    public function tripletteMelee(): static
    {
        return $this->state(fn (array $attributes) => [
            'format' => CompetitionFormat::TRIPLETTE_MELEE,
        ]);
    }

    public function teteATete(): static
    {
        return $this->state(fn (array $attributes) => [
            'format' => CompetitionFormat::TETE_A_TETE,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MemberFactory extends Factory
{
    protected $model = Member::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-18 years'),
            'gender' => fake()->randomElement(['male', 'female']),
            'sport' => 'petanque',
            'position' => fake()->randomElement(['pointeur', 'tireur', 'milieu']),
            'is_licensed' => fake()->boolean(70),
            'license_number' => fake()->optional(0.7)->numerify('LIC-########'),
            'license_expiry' => fake()->optional(0.7)->dateTimeBetween('now', '+1 year'),
            'has_locker' => fake()->boolean(30),
            'locker_number' => null,
            'has_member_card' => fake()->boolean(50),
            'is_active' => true,
            'rating' => fake()->numberBetween(0, 1000),
            'games_played' => fake()->numberBetween(0, 100),
            'games_won' => fake()->numberBetween(0, 50),
            'games_lost' => fake()->numberBetween(0, 50),
            'archived_at' => null,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }

    public function licensed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_licensed' => true,
            'license_number' => fake()->numerify('LIC-########'),
            'license_expiry' => fake()->dateTimeBetween('now', '+1 year'),
        ]);
    }

    public function expiredLicense(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_licensed' => true,
            'license_number' => fake()->numerify('LIC-########'),
            'license_expiry' => fake()->dateTimeBetween('-1 year', '-1 day'),
        ]);
    }

    public function withStats(int $played, int $won): static
    {
        return $this->state(fn (array $attributes) => [
            'games_played' => $played,
            'games_won' => $won,
            'games_lost' => $played - $won,
        ]);
    }
}

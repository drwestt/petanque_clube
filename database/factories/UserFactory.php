<?php

namespace Database\Factories;

use App\Enums\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_admin' => false,
            'club_name' => fake()->company(),
            'plan' => Plan::FREE,
            'plan_expires_at' => null,
            'default_license_price' => 50.00,
            'default_locker_price' => 30.00,
            'default_card_price' => 10.00,
            'license_in_budget' => true,
            'locker_in_budget' => true,
            'card_in_budget' => true,
            'points_per_win' => 10,
            'terrains_count' => 4,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Set the user as an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
        ]);
    }

    /**
     * Set the user with FREE plan.
     */
    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => Plan::FREE,
            'plan_expires_at' => null,
        ]);
    }

    /**
     * Set the user with CLUB plan.
     */
    public function club(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);
    }

    /**
     * Set the user with PRO plan.
     */
    public function pro(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => Plan::PRO,
            'plan_expires_at' => now()->addMonth(),
        ]);
    }

    /**
     * Set the plan as expired.
     */
    public function expiredPlan(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_expires_at' => now()->subDay(),
        ]);
    }
}

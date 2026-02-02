<?php

namespace Database\Factories;

use App\Models\BoardMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class BoardMemberFactory extends Factory
{
    protected $model = BoardMember::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'member_id' => Member::factory(),
            'role' => fake()->randomElement(['president', 'treasurer', 'secretary']),
            'password' => Hash::make('password'),
            'can_access_budget' => fake()->boolean(50),
            'is_active' => true,
            'last_login_at' => null,
        ];
    }

    public function president(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'president',
            'can_access_budget' => true,
        ]);
    }

    public function treasurer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'treasurer',
            'can_access_budget' => true,
        ]);
    }

    public function secretary(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'secretary',
            'can_access_budget' => false,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function withBudgetAccess(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_access_budget' => true,
        ]);
    }

    public function withoutBudgetAccess(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_access_budget' => false,
        ]);
    }
}

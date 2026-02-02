<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Season;
use App\Models\SeasonMember;
use Illuminate\Database\Eloquent\Factories\Factory;

class SeasonMemberFactory extends Factory
{
    protected $model = SeasonMember::class;

    public function definition(): array
    {
        return [
            'season_id' => Season::factory(),
            'member_id' => Member::factory(),
            'has_license' => fake()->boolean(70),
            'has_locker' => fake()->boolean(30),
            'has_card' => fake()->boolean(50),
            'license_amount' => 50.00,
            'locker_amount' => 30.00,
            'card_amount' => 10.00,
            'total_amount' => 90.00,
            'amount_paid' => 0,
            'payment_status' => 'pending',
            'payment_method' => null,
            'paid_at' => null,
            'notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_paid' => $attributes['total_amount'] ?? 90.00,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_paid' => ($attributes['total_amount'] ?? 90.00) / 2,
            'payment_status' => 'partial',
            'payment_method' => 'cash',
        ]);
    }
}

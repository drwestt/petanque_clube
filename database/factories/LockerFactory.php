<?php

namespace Database\Factories;

use App\Models\Locker;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LockerFactory extends Factory
{
    protected $model = Locker::class;

    public function definition(): array
    {
        static $lockerNumber = 0;
        $lockerNumber++;

        return [
            'user_id' => User::factory(),
            'number' => str_pad($lockerNumber, 3, '0', STR_PAD_LEFT),
            'location' => fake()->randomElement(['A', 'B', 'C']).fake()->numberBetween(1, 10),
            'member_id' => null,
        ];
    }

    public function assigned(?Member $member = null): static
    {
        return $this->state(fn (array $attributes) => [
            'member_id' => $member?->id ?? Member::factory(),
        ]);
    }
}

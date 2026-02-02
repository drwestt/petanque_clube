<?php

namespace Tests\Feature\Security;

use App\Enums\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_user_has_member_limit(): void
    {
        $user = User::factory()->create(['plan' => Plan::FREE]);

        // FREE plan: 20 members max
        $this->assertEquals(20, $user->activePlan()->getLimit('max_members'));
    }

    public function test_free_user_cannot_access_budget(): void
    {
        $user = User::factory()->create(['plan' => Plan::FREE]);

        $this->assertFalse($user->hasFeature('budget_access'));
    }

    public function test_club_user_can_access_budget(): void
    {
        $user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $this->assertTrue($user->hasFeature('budget_access'));
    }

    public function test_free_user_cannot_access_competitions(): void
    {
        $user = User::factory()->create(['plan' => Plan::FREE]);

        $this->assertFalse($user->hasFeature('competitions_access'));
    }

    public function test_club_user_can_access_competitions(): void
    {
        $user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $this->assertTrue($user->hasFeature('competitions_access'));
    }

    public function test_expired_plan_reverts_to_free(): void
    {
        $user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->subDay(),
        ]);

        $this->assertEquals(Plan::FREE, $user->activePlan());
        $this->assertFalse($user->hasFeature('budget_access'));
    }

    public function test_pro_user_has_unlimited_members(): void
    {
        $user = User::factory()->create([
            'plan' => Plan::PRO,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $this->assertTrue($user->activePlan()->isUnlimited('max_members'));
    }

    public function test_can_create_member_respects_limits(): void
    {
        $user = User::factory()->create(['plan' => Plan::FREE]);

        // Initially can create
        $this->assertTrue($user->canCreateMember());

        // Create members up to limit
        for ($i = 0; $i < 20; $i++) {
            $user->members()->create([
                'first_name' => "Member $i",
                'last_name' => 'Test',
                'email' => "member$i@test.com",
            ]);
        }

        // Should not be able to create more
        $this->assertFalse($user->fresh()->canCreateMember());
    }
}

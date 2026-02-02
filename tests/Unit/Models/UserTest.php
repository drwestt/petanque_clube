<?php

namespace Tests\Unit\Models;

use App\Enums\Plan;
use App\Models\Locker;
use App\Models\Member;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_check_if_user_is_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->admin()->create();

        $this->assertFalse($user->isAdmin());
        $this->assertTrue($admin->isAdmin());
    }

    /** @test */
    public function it_returns_free_plan_for_new_users(): void
    {
        $user = User::factory()->free()->create();

        $this->assertEquals(Plan::FREE, $user->activePlan());
        $this->assertTrue($user->isFree());
        $this->assertFalse($user->isPro());
        $this->assertFalse($user->isClub());
        $this->assertFalse($user->isPaid());
    }

    /** @test */
    public function it_returns_club_plan_for_club_users(): void
    {
        $user = User::factory()->club()->create();

        $this->assertEquals(Plan::CLUB, $user->activePlan());
        $this->assertTrue($user->isClub());
        $this->assertFalse($user->isPro());
        $this->assertFalse($user->isFree());
        $this->assertTrue($user->isPaid());
    }

    /** @test */
    public function it_returns_pro_plan_for_pro_users(): void
    {
        $user = User::factory()->pro()->create();

        $this->assertEquals(Plan::PRO, $user->activePlan());
        $this->assertTrue($user->isPro());
        $this->assertFalse($user->isClub());
        $this->assertFalse($user->isFree());
        $this->assertTrue($user->isPaid());
    }

    /** @test */
    public function it_returns_free_plan_when_paid_plan_expires(): void
    {
        $user = User::factory()->club()->expiredPlan()->create();

        $this->assertEquals(Plan::FREE, $user->activePlan());
        $this->assertTrue($user->isFree());
        $this->assertFalse($user->isClub());
    }

    /** @test */
    public function it_returns_active_plan_when_plan_has_no_expiry(): void
    {
        $user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => null,
        ]);

        $this->assertEquals(Plan::CLUB, $user->activePlan());
    }

    /** @test */
    public function it_can_create_member_within_free_plan_limit(): void
    {
        $user = User::factory()->free()->create();

        // Free plan allows 20 members
        $this->assertTrue($user->canCreateMember());

        // Create 20 members
        Member::factory()->count(20)->create(['user_id' => $user->id]);

        $user->refresh();
        $this->assertFalse($user->canCreateMember());
    }

    /** @test */
    public function it_can_create_more_members_with_club_plan(): void
    {
        $user = User::factory()->club()->create();

        // Create 20 members (free plan limit)
        Member::factory()->count(20)->create(['user_id' => $user->id]);

        $user->refresh();
        $this->assertTrue($user->canCreateMember());
    }

    /** @test */
    public function it_can_create_locker_within_plan_limit(): void
    {
        $user = User::factory()->free()->create();

        // Free plan allows 10 lockers
        $this->assertTrue($user->canCreateLocker());

        Locker::factory()->count(10)->create(['user_id' => $user->id]);

        $user->refresh();
        $this->assertFalse($user->canCreateLocker());
    }

    /** @test */
    public function it_can_create_season_within_plan_limit(): void
    {
        $user = User::factory()->free()->create();

        // Free plan allows 2 seasons
        $this->assertTrue($user->canCreateSeason());

        Season::factory()->count(2)->create(['user_id' => $user->id]);

        $user->refresh();
        $this->assertFalse($user->canCreateSeason());
    }

    /** @test */
    public function it_checks_feature_availability(): void
    {
        $freeUser = User::factory()->free()->create();
        $clubUser = User::factory()->club()->create();
        $proUser = User::factory()->pro()->create();

        // Free plan doesn't have budget access
        $this->assertFalse($freeUser->hasFeature('budget_access'));

        // Club plan has budget access
        $this->assertTrue($clubUser->hasFeature('budget_access'));

        // Pro plan has all features
        $this->assertTrue($proUser->hasFeature('budget_access'));
        $this->assertTrue($proUser->hasFeature('api_access'));
    }

    /** @test */
    public function it_returns_plan_limits(): void
    {
        $user = User::factory()->free()->create();
        $limits = $user->getPlanLimits();

        $this->assertArrayHasKey('max_members', $limits);
        $this->assertArrayHasKey('max_seasons', $limits);
        $this->assertArrayHasKey('max_lockers', $limits);
        $this->assertEquals(20, $limits['max_members']);
    }

    /** @test */
    public function it_calculates_remaining_limits(): void
    {
        $user = User::factory()->free()->create();
        Member::factory()->count(5)->create(['user_id' => $user->id]);
        Season::factory()->count(1)->create(['user_id' => $user->id]);
        Locker::factory()->count(3)->create(['user_id' => $user->id]);

        $user->refresh();
        $remaining = $user->getRemainingLimits();

        $this->assertEquals(15, $remaining['members']); // 20 - 5
        $this->assertEquals(1, $remaining['seasons']);  // 2 - 1
        $this->assertEquals(7, $remaining['lockers']);  // 10 - 3
    }

    /** @test */
    public function it_returns_current_season(): void
    {
        $user = User::factory()->create();
        Season::factory()->create(['user_id' => $user->id, 'is_current' => false]);
        $currentSeason = Season::factory()->current()->create(['user_id' => $user->id]);

        $this->assertEquals($currentSeason->id, $user->currentSeason()->id);
    }

    /** @test */
    public function it_returns_null_when_no_current_season(): void
    {
        $user = User::factory()->create();
        Season::factory()->create(['user_id' => $user->id, 'is_current' => false]);

        $this->assertNull($user->currentSeason());
    }

    /** @test */
    public function it_has_many_members(): void
    {
        $user = User::factory()->create();
        Member::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(3, $user->members);
    }

    /** @test */
    public function it_has_many_seasons(): void
    {
        $user = User::factory()->create();
        Season::factory()->count(2)->create(['user_id' => $user->id]);

        $this->assertCount(2, $user->seasons);
    }

    /** @test */
    public function it_has_many_lockers(): void
    {
        $user = User::factory()->create();
        Locker::factory()->count(5)->create(['user_id' => $user->id]);

        $this->assertCount(5, $user->lockers);
    }

    /** @test */
    public function it_calculates_max_teams_for_competition(): void
    {
        $user = User::factory()->create(['terrains_count' => 5]);

        $this->assertEquals(10, $user->getMaxTeamsForCompetition());
    }

    /** @test */
    public function it_uses_database_default_terrains_count(): void
    {
        // When not specifying terrains_count, the database default (10) is used
        $user = User::factory()->create();

        $this->assertEquals(8, $user->getMaxTeamsForCompetition()); // 4 * 2 (factory default)
    }
}

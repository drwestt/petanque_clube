<?php

namespace Tests\Feature\Security;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_see_own_members(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $member1 = $user1->members()->create([
            'first_name' => 'User1',
            'last_name' => 'Member',
            'email' => 'user1member@test.com',
        ]);

        $member2 = $user2->members()->create([
            'first_name' => 'User2',
            'last_name' => 'Member',
            'email' => 'user2member@test.com',
        ]);

        $this->actingAs($user1);

        // User1 should only see their own member
        $this->assertCount(1, $user1->members);
        $this->assertEquals($member1->id, $user1->members->first()->id);

        // User1 should not see User2's member in their relationship
        $this->assertFalse($user1->members->contains($member2));
    }

    public function test_user_cannot_access_another_users_season(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $season1 = $user1->seasons()->create([
            'name' => 'User1 Season',
            'start_date' => now(),
            'end_date' => now()->addYear(),
            'is_current' => true,
        ]);

        $season2 = $user2->seasons()->create([
            'name' => 'User2 Season',
            'start_date' => now(),
            'end_date' => now()->addYear(),
            'is_current' => true,
        ]);

        $this->actingAs($user1);

        // User1 should only have their own season
        $this->assertCount(1, $user1->seasons);
        $this->assertEquals($season1->id, $user1->seasons->first()->id);
    }

    public function test_member_belongs_to_user(): void
    {
        $user = User::factory()->create();

        $member = $user->members()->create([
            'first_name' => 'Test',
            'last_name' => 'Member',
            'email' => 'test@example.com',
        ]);

        $this->assertEquals($user->id, $member->user_id);
        $this->assertInstanceOf(User::class, $member->user);
    }

    public function test_competition_is_scoped_to_user(): void
    {
        $user1 = User::factory()->create([
            'plan' => \App\Enums\Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $user2 = User::factory()->create([
            'plan' => \App\Enums\Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $comp1 = $user1->competitions()->create([
            'name' => 'User1 Competition',
            'type' => \App\Enums\CompetitionType::MEMBERS_ONLY,
            'format' => \App\Enums\CompetitionFormat::DOUBLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $comp2 = $user2->competitions()->create([
            'name' => 'User2 Competition',
            'type' => \App\Enums\CompetitionType::MEMBERS_ONLY,
            'format' => \App\Enums\CompetitionFormat::DOUBLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $this->actingAs($user1);

        // User1 should only see their competition
        $this->assertCount(1, $user1->competitions);
        $this->assertEquals($comp1->id, $user1->competitions->first()->id);
    }

    public function test_transaction_is_scoped_to_user(): void
    {
        $user1 = User::factory()->create([
            'plan' => \App\Enums\Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $user2 = User::factory()->create([
            'plan' => \App\Enums\Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $tx1 = $user1->transactions()->create([
            'type' => 'income',
            'category' => 'Cotisations',
            'amount' => 100,
            'date' => now(),
            'description' => 'User1 Transaction',
        ]);

        $tx2 = $user2->transactions()->create([
            'type' => 'income',
            'category' => 'Cotisations',
            'amount' => 200,
            'date' => now(),
            'description' => 'User2 Transaction',
        ]);

        $this->actingAs($user1);

        // User1 should only see their transaction
        $this->assertCount(1, $user1->transactions);
        $this->assertEquals($tx1->id, $user1->transactions->first()->id);
    }
}

<?php

namespace Tests\Unit\Enums;

use App\Enums\Plan;
use Tests\TestCase;

class PlanTest extends TestCase
{
    public function test_free_plan_has_correct_limits(): void
    {
        $this->assertEquals(20, Plan::FREE->getLimit('max_members'));
        $this->assertEquals(2, Plan::FREE->getLimit('max_seasons'));
        $this->assertEquals(10, Plan::FREE->getLimit('max_lockers'));
    }

    public function test_club_plan_has_correct_limits(): void
    {
        $this->assertEquals(200, Plan::CLUB->getLimit('max_members'));
        $this->assertEquals(10, Plan::CLUB->getLimit('max_seasons'));
        $this->assertEquals(100, Plan::CLUB->getLimit('max_lockers'));
    }

    public function test_pro_plan_has_unlimited(): void
    {
        $this->assertEquals(PHP_INT_MAX, Plan::PRO->getLimit('max_members'));
        $this->assertEquals(PHP_INT_MAX, Plan::PRO->getLimit('max_seasons'));
        $this->assertEquals(PHP_INT_MAX, Plan::PRO->getLimit('max_lockers'));
    }

    public function test_free_plan_features(): void
    {
        $this->assertFalse(Plan::FREE->hasFeature('budget_access'));
        $this->assertFalse(Plan::FREE->hasFeature('teams_access'));
        $this->assertFalse(Plan::FREE->hasFeature('competitions_access'));
        $this->assertFalse(Plan::FREE->hasFeature('stock_access'));
    }

    public function test_club_plan_features(): void
    {
        $this->assertTrue(Plan::CLUB->hasFeature('budget_access'));
        $this->assertTrue(Plan::CLUB->hasFeature('teams_access'));
        $this->assertTrue(Plan::CLUB->hasFeature('competitions_access'));
        $this->assertTrue(Plan::CLUB->hasFeature('stock_access'));
        $this->assertFalse(Plan::CLUB->hasFeature('multi_admin'));
    }

    public function test_pro_plan_features(): void
    {
        $this->assertTrue(Plan::PRO->hasFeature('budget_access'));
        $this->assertTrue(Plan::PRO->hasFeature('multi_admin'));
        $this->assertTrue(Plan::PRO->hasFeature('api_access'));
    }

    public function test_plan_prices(): void
    {
        $freePlan = Plan::allPlans()[Plan::FREE->value];
        $clubPlan = Plan::allPlans()[Plan::CLUB->value];
        $proPlan = Plan::allPlans()[Plan::PRO->value];

        $this->assertEquals(0, $freePlan['price']);
        $this->assertGreaterThan(0, $clubPlan['price']);
        $this->assertGreaterThan($clubPlan['price'], $proPlan['price']);
    }

    public function test_plan_labels(): void
    {
        $this->assertNotEmpty(Plan::FREE->label());
        $this->assertNotEmpty(Plan::CLUB->label());
        $this->assertNotEmpty(Plan::PRO->label());
    }

    public function test_is_paid(): void
    {
        $this->assertFalse(Plan::FREE->isPaid());
        $this->assertTrue(Plan::CLUB->isPaid());
        $this->assertTrue(Plan::PRO->isPaid());
    }
}

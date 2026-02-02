<?php

namespace Tests\Unit\Models;

use App\Models\Member;
use App\Models\Season;
use App\Models\SeasonMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_archive_a_member(): void
    {
        $member = Member::factory()->create(['archived_at' => null]);

        $this->assertFalse($member->isArchived());
        $this->assertNull($member->archived_at);

        $member->archive();

        $this->assertTrue($member->isArchived());
        $this->assertNotNull($member->archived_at);
    }

    /** @test */
    public function it_can_restore_an_archived_member(): void
    {
        $member = Member::factory()->archived()->create();

        $this->assertTrue($member->isArchived());

        $member->restore();

        $this->assertFalse($member->isArchived());
        $this->assertNull($member->archived_at);
    }

    /** @test */
    public function it_returns_full_name_attribute(): void
    {
        $member = Member::factory()->create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
        ]);

        $this->assertEquals('Jean Dupont', $member->full_name);
    }

    /** @test */
    public function it_calculates_age_from_birth_date(): void
    {
        $birthDate = Carbon::now()->subYears(30);
        $member = Member::factory()->create(['birth_date' => $birthDate]);

        $this->assertEquals(30, $member->age);
    }

    /** @test */
    public function it_returns_null_age_when_no_birth_date(): void
    {
        $member = Member::factory()->create(['birth_date' => null]);

        $this->assertNull($member->age);
    }

    /** @test */
    public function it_calculates_win_rate(): void
    {
        $member = Member::factory()->withStats(10, 7)->create();

        $this->assertEquals(70.0, $member->win_rate);
    }

    /** @test */
    public function it_returns_zero_win_rate_when_no_games_played(): void
    {
        $member = Member::factory()->withStats(0, 0)->create();

        $this->assertEquals(0, $member->win_rate);
    }

    /** @test */
    public function it_calculates_decimal_win_rate(): void
    {
        $member = Member::factory()->withStats(3, 1)->create();

        $this->assertEquals(33.3, $member->win_rate);
    }

    /** @test */
    public function it_checks_if_license_is_expired(): void
    {
        $expiredMember = Member::factory()->expiredLicense()->create();

        $this->assertTrue($expiredMember->isLicenseExpired());
    }

    /** @test */
    public function it_returns_false_when_license_is_not_expired(): void
    {
        $member = Member::factory()->licensed()->create();

        $this->assertFalse($member->isLicenseExpired());
    }

    /** @test */
    public function it_returns_false_for_license_expired_when_not_licensed(): void
    {
        $member = Member::factory()->create([
            'is_licensed' => false,
            'license_expiry' => Carbon::now()->subDay(),
        ]);

        $this->assertFalse($member->isLicenseExpired());
    }

    /** @test */
    public function it_returns_false_for_license_expired_when_no_expiry_date(): void
    {
        $member = Member::factory()->create([
            'is_licensed' => true,
            'license_expiry' => null,
        ]);

        $this->assertFalse($member->isLicenseExpired());
    }

    /** @test */
    public function it_scopes_active_members(): void
    {
        $user = User::factory()->create();
        Member::factory()->count(3)->create(['user_id' => $user->id, 'archived_at' => null]);
        Member::factory()->count(2)->archived()->create(['user_id' => $user->id]);

        $activeMembers = Member::active()->where('user_id', $user->id)->get();

        $this->assertCount(3, $activeMembers);
    }

    /** @test */
    public function it_scopes_archived_members(): void
    {
        $user = User::factory()->create();
        Member::factory()->count(3)->create(['user_id' => $user->id, 'archived_at' => null]);
        Member::factory()->count(2)->archived()->create(['user_id' => $user->id]);

        $archivedMembers = Member::archived()->where('user_id', $user->id)->get();

        $this->assertCount(2, $archivedMembers);
    }

    /** @test */
    public function it_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);

        $this->assertEquals($user->id, $member->user->id);
    }

    /** @test */
    public function it_has_many_season_members(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        $season = Season::factory()->create(['user_id' => $user->id]);

        SeasonMember::factory()->create([
            'member_id' => $member->id,
            'season_id' => $season->id,
        ]);

        $this->assertCount(1, $member->seasonMembers);
    }

    /** @test */
    public function it_returns_positions(): void
    {
        $positions = Member::getPositions();

        $this->assertArrayHasKey('pointeur', $positions);
        $this->assertArrayHasKey('tireur', $positions);
        $this->assertArrayHasKey('milieu', $positions);
    }
}

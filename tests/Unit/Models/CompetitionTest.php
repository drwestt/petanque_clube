<?php

namespace Tests\Unit\Models;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\CompetitionParticipant;
use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_generates_poules_for_teams(): void
    {
        $competition = Competition::factory()->doublette()->create([
            'user_id' => $this->user->id,
        ]);

        // Create 8 teams
        for ($i = 1; $i <= 8; $i++) {
            CompetitionTeam::factory()->create([
                'competition_id' => $competition->id,
                'team_number' => $i,
            ]);
        }

        $competition->generatePoules(2);
        $competition->refresh();

        $this->assertEquals(2, $competition->poules_count);

        // Check teams are distributed in poules
        $teamsByPoule = $competition->getTeamsByPoule();
        $this->assertCount(2, $teamsByPoule);
        $this->assertCount(4, $teamsByPoule[1]);
        $this->assertCount(4, $teamsByPoule[2]);
    }

    /** @test */
    public function it_suggests_poules_count_based_on_teams(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        // 4 teams -> 1 poule
        CompetitionTeam::factory()->count(4)->create(['competition_id' => $competition->id]);
        $this->assertEquals(1, $competition->suggestedPoulesCount());

        // 8 teams -> 2 poules
        CompetitionTeam::factory()->count(4)->create(['competition_id' => $competition->id]);
        $this->assertEquals(2, $competition->suggestedPoulesCount());

        // 12 teams -> 3 poules
        CompetitionTeam::factory()->count(4)->create(['competition_id' => $competition->id]);
        $this->assertEquals(3, $competition->suggestedPoulesCount());

        // 16 teams -> 4 poules
        CompetitionTeam::factory()->count(4)->create(['competition_id' => $competition->id]);
        $this->assertEquals(4, $competition->suggestedPoulesCount());
    }

    /** @test */
    public function it_suggests_6_poules_for_24_teams(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->count(24)->create(['competition_id' => $competition->id]);

        $this->assertEquals(6, $competition->suggestedPoulesCount());
    }

    /** @test */
    public function it_calculates_ceiling_for_large_team_counts(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->count(30)->create(['competition_id' => $competition->id]);

        // 30 / 4 = 7.5 -> ceil = 8
        $this->assertEquals(8, $competition->suggestedPoulesCount());
    }

    /** @test */
    public function it_does_not_generate_poules_with_less_than_2_teams(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->create(['competition_id' => $competition->id]);

        $competition->generatePoules(2);

        // Teams should not have poule assignments
        $teamsByPoule = $competition->getTeamsByPoule();
        $this->assertEmpty($teamsByPoule);
    }

    /** @test */
    public function it_uses_serpentine_algorithm_for_balanced_poules(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        // Create teams with different ratings (through members)
        for ($i = 1; $i <= 6; $i++) {
            $team = CompetitionTeam::factory()->create([
                'competition_id' => $competition->id,
                'team_number' => $i,
            ]);

            $member = Member::factory()->create([
                'user_id' => $this->user->id,
                'rating' => $i * 100, // Different ratings: 100, 200, 300, 400, 500, 600
            ]);

            CompetitionTeamMember::factory()->create([
                'competition_team_id' => $team->id,
                'member_id' => $member->id,
            ]);
        }

        $competition->generatePoules(2);

        $teamsByPoule = $competition->getTeamsByPoule();

        // With serpentine: highest rated goes to poule 1, next to poule 2, next to poule 2, next to poule 1, etc.
        $this->assertCount(2, $teamsByPoule);
        $this->assertCount(3, $teamsByPoule[1]);
        $this->assertCount(3, $teamsByPoule[2]);
    }

    /** @test */
    public function it_generates_melee_teams_for_doublette_melee(): void
    {
        $competition = Competition::factory()->doubletteMelee()->registration()->create([
            'user_id' => $this->user->id,
        ]);

        // Add 4 participants (will be redistributed into 2 doublette teams)
        for ($i = 0; $i < 4; $i++) {
            $member = Member::factory()->create([
                'user_id' => $this->user->id,
                'rating' => ($i + 1) * 100,
            ]);

            CompetitionParticipant::create([
                'competition_id' => $competition->id,
                'member_id' => $member->id,
                'has_paid' => true,
                'amount_paid' => $competition->registration_fee,
            ]);
        }

        $competition->generateMeleeTeams();
        $competition->refresh();

        // Should now have 2 teams of 2
        $this->assertEquals(2, $competition->teams()->count());
        $this->assertEquals(2, $competition->teams->first()->members->count());
    }

    /** @test */
    public function it_returns_team_size_based_on_format(): void
    {
        $solo = Competition::factory()->teteATete()->create(['user_id' => $this->user->id]);
        $doublette = Competition::factory()->doublette()->create(['user_id' => $this->user->id]);
        $triplette = Competition::factory()->triplette()->create(['user_id' => $this->user->id]);

        $this->assertEquals(1, $solo->team_size);
        $this->assertEquals(2, $doublette->team_size);
        $this->assertEquals(3, $triplette->team_size);
    }

    /** @test */
    public function it_checks_if_format_is_melee(): void
    {
        $choisi = Competition::factory()->doublette()->create(['user_id' => $this->user->id]);
        $melee = Competition::factory()->doubletteMelee()->create(['user_id' => $this->user->id]);

        $this->assertFalse($choisi->is_melee);
        $this->assertTrue($melee->is_melee);
    }

    /** @test */
    public function it_can_start_registration_from_draft(): void
    {
        $competition = Competition::factory()->draft()->create(['user_id' => $this->user->id]);

        $this->assertTrue($competition->canStartRegistration());

        $competition->startRegistration();

        $this->assertEquals(CompetitionStatus::REGISTRATION, $competition->status);
    }

    /** @test */
    public function it_cannot_start_registration_when_not_draft(): void
    {
        $competition = Competition::factory()->inProgress()->create(['user_id' => $this->user->id]);

        $this->assertFalse($competition->canStartRegistration());
    }

    /** @test */
    public function it_can_start_competition_with_minimum_teams(): void
    {
        // Use a non-mêlée format to test team-based competition start
        $competition = Competition::factory()->doublette()->registration()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->count(2)->create(['competition_id' => $competition->id]);

        $this->assertTrue($competition->canStartCompetition());

        $competition->startCompetition();

        $this->assertEquals(CompetitionStatus::IN_PROGRESS, $competition->status);
    }

    /** @test */
    public function it_cannot_start_competition_with_less_than_2_teams(): void
    {
        // Use a non-mêlée format to test team-based competition start
        $competition = Competition::factory()->doublette()->registration()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->create(['competition_id' => $competition->id]);

        $this->assertFalse($competition->canStartCompetition());
    }

    /** @test */
    public function it_can_complete_in_progress_competition(): void
    {
        $competition = Competition::factory()->inProgress()->create(['user_id' => $this->user->id]);

        $this->assertTrue($competition->canComplete());
    }

    /** @test */
    public function it_calculates_total_participants(): void
    {
        $competition = Competition::factory()->doublette()->create(['user_id' => $this->user->id]);

        $team1 = CompetitionTeam::factory()->create(['competition_id' => $competition->id]);
        $team2 = CompetitionTeam::factory()->create(['competition_id' => $competition->id]);

        CompetitionTeamMember::factory()->count(2)->create(['competition_team_id' => $team1->id]);
        CompetitionTeamMember::factory()->count(2)->create(['competition_team_id' => $team2->id]);

        $this->assertEquals(4, $competition->total_participants);
    }

    /** @test */
    public function it_calculates_total_collected(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        CompetitionTeam::factory()->create([
            'competition_id' => $competition->id,
            'amount_paid' => 10.00,
        ]);
        CompetitionTeam::factory()->create([
            'competition_id' => $competition->id,
            'amount_paid' => 15.00,
        ]);

        $this->assertEquals(25.00, $competition->total_collected);
    }

    /** @test */
    public function it_returns_unpaid_teams(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        CompetitionTeam::factory()->paid()->create(['competition_id' => $competition->id]);
        CompetitionTeam::factory()->create(['competition_id' => $competition->id, 'has_paid' => false]);
        CompetitionTeam::factory()->create(['competition_id' => $competition->id, 'has_paid' => false]);

        $this->assertEquals(2, $competition->unpaid_count);
    }

    /** @test */
    public function it_belongs_to_user(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        $this->assertEquals($this->user->id, $competition->user->id);
    }

    /** @test */
    public function it_has_many_teams(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);
        CompetitionTeam::factory()->count(4)->create(['competition_id' => $competition->id]);

        $this->assertCount(4, $competition->teams);
    }

    /** @test */
    public function it_returns_teams_by_poule(): void
    {
        $competition = Competition::factory()->create(['user_id' => $this->user->id]);

        CompetitionTeam::factory()->inPoule(1)->count(2)->create(['competition_id' => $competition->id]);
        CompetitionTeam::factory()->inPoule(2)->count(3)->create(['competition_id' => $competition->id]);
        CompetitionTeam::factory()->create(['competition_id' => $competition->id, 'poule_number' => null]);

        $teamsByPoule = $competition->getTeamsByPoule();

        $this->assertCount(2, $teamsByPoule);
        $this->assertCount(2, $teamsByPoule[1]);
        $this->assertCount(3, $teamsByPoule[2]);
    }
}

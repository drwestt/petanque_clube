<?php

namespace Tests\Unit\Models;

use App\Models\Competition;
use App\Models\CompetitionMatch;
use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionMatchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Competition $competition;

    private CompetitionTeam $team1;

    private CompetitionTeam $team2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['points_per_win' => 10]);
        $this->competition = Competition::factory()->inProgress()->create([
            'user_id' => $this->user->id,
        ]);
        $this->team1 = CompetitionTeam::factory()->create([
            'competition_id' => $this->competition->id,
            'team_number' => 1,
        ]);
        $this->team2 = CompetitionTeam::factory()->create([
            'competition_id' => $this->competition->id,
            'team_number' => 2,
        ]);
    }

    /** @test */
    public function it_can_complete_a_match_with_team1_winning(): void
    {
        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $match->complete(13, 8);
        $match->refresh();

        $this->assertEquals('completed', $match->status);
        $this->assertEquals(13, $match->team1_score);
        $this->assertEquals(8, $match->team2_score);
        $this->assertEquals($this->team1->id, $match->winner_team_id);
        $this->assertNotNull($match->completed_at);
    }

    /** @test */
    public function it_can_complete_a_match_with_team2_winning(): void
    {
        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $match->complete(5, 13);
        $match->refresh();

        $this->assertEquals($this->team2->id, $match->winner_team_id);
    }

    /** @test */
    public function it_can_complete_with_explicit_winner(): void
    {
        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        // Team 2 wins even with lower score (e.g., forfeit)
        $match->completeWithWinner(10, 5, $this->team2->id);
        $match->refresh();

        $this->assertEquals($this->team2->id, $match->winner_team_id);
        $this->assertEquals(10, $match->team1_score);
        $this->assertEquals(5, $match->team2_score);
    }

    /** @test */
    public function it_updates_team_stats_on_completion(): void
    {
        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $match->complete(13, 8);

        $this->team1->refresh();
        $this->team2->refresh();

        $this->assertEquals(1, $this->team1->wins);
        $this->assertEquals(0, $this->team1->losses);
        $this->assertEquals(13, $this->team1->points_for);
        $this->assertEquals(8, $this->team1->points_against);

        $this->assertEquals(0, $this->team2->wins);
        $this->assertEquals(1, $this->team2->losses);
        $this->assertEquals(8, $this->team2->points_for);
        $this->assertEquals(13, $this->team2->points_against);
    }

    /** @test */
    public function it_updates_member_stats_on_completion(): void
    {
        $member = Member::factory()->create([
            'user_id' => $this->user->id,
            'games_played' => 0,
            'games_won' => 0,
            'rating' => 100,
        ]);

        CompetitionTeamMember::factory()->create([
            'competition_team_id' => $this->team1->id,
            'member_id' => $member->id,
        ]);

        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $match->complete(13, 8); // Team 1 wins

        $member->refresh();

        $this->assertEquals(1, $member->games_played);
        $this->assertEquals(1, $member->games_won);
        $this->assertEquals(110, $member->rating); // 100 + 10 points per win
    }

    /** @test */
    public function it_can_reset_match_score(): void
    {
        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'team1_score' => 13,
            'team2_score' => 8,
            'winner_team_id' => $this->team1->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Set up team stats as if match was completed
        $this->team1->update(['wins' => 1, 'points_for' => 13, 'points_against' => 8]);
        $this->team2->update(['losses' => 1, 'points_for' => 8, 'points_against' => 13]);

        $match->resetScore();
        $match->refresh();

        $this->assertEquals('pending', $match->status);
        $this->assertNull($match->team1_score);
        $this->assertNull($match->team2_score);
        $this->assertNull($match->winner_team_id);
        $this->assertNull($match->started_at);
        $this->assertNull($match->completed_at);
    }

    /** @test */
    public function it_reverts_team_stats_on_reset(): void
    {
        // Set up match as completed
        $this->team1->update(['wins' => 1, 'points_for' => 13, 'points_against' => 8]);
        $this->team2->update(['losses' => 1, 'points_for' => 8, 'points_against' => 13]);

        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'team1_score' => 13,
            'team2_score' => 8,
            'winner_team_id' => $this->team1->id,
            'status' => 'completed',
        ]);

        $match->resetScore();

        $this->team1->refresh();
        $this->team2->refresh();

        $this->assertEquals(0, $this->team1->wins);
        $this->assertEquals(0, $this->team1->points_for);
        $this->assertEquals(0, $this->team2->losses);
    }

    /** @test */
    public function it_reverts_member_stats_on_reset(): void
    {
        $member = Member::factory()->create([
            'user_id' => $this->user->id,
            'games_played' => 1,
            'games_won' => 1,
            'rating' => 110,
        ]);

        CompetitionTeamMember::factory()->create([
            'competition_team_id' => $this->team1->id,
            'member_id' => $member->id,
        ]);

        $this->team1->update(['wins' => 1, 'points_for' => 13, 'points_against' => 8]);
        $this->team2->update(['losses' => 1, 'points_for' => 8, 'points_against' => 13]);

        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'team1_score' => 13,
            'team2_score' => 8,
            'winner_team_id' => $this->team1->id,
            'status' => 'completed',
        ]);

        $match->resetScore();

        $member->refresh();

        $this->assertEquals(0, $member->games_played);
        $this->assertEquals(0, $member->games_won);
        $this->assertEquals(100, $member->rating); // 110 - 10 points
    }

    /** @test */
    public function it_does_not_update_stats_for_bye_matches(): void
    {
        $byeTeam = CompetitionTeam::factory()->create([
            'competition_id' => $this->competition->id,
            'name' => 'BYE',
        ]);

        $member = Member::factory()->create([
            'user_id' => $this->user->id,
            'games_played' => 0,
            'games_won' => 0,
            'rating' => 100,
        ]);

        CompetitionTeamMember::factory()->create([
            'competition_team_id' => $this->team1->id,
            'member_id' => $member->id,
        ]);

        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $byeTeam->id,
        ]);

        $match->complete(13, 0);

        $member->refresh();

        // Member stats should not be updated for BYE match
        $this->assertEquals(0, $member->games_played);
        $this->assertEquals(0, $member->games_won);
        $this->assertEquals(100, $member->rating);
    }

    /** @test */
    public function it_checks_if_match_is_bye_match(): void
    {
        $byeTeam = CompetitionTeam::factory()->create([
            'competition_id' => $this->competition->id,
            'name' => 'BYE',
        ]);

        $byeMatch = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $byeTeam->id,
        ]);

        $normalMatch = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $this->assertTrue($byeMatch->isByeMatch());
        $this->assertFalse($normalMatch->isByeMatch());
    }

    /** @test */
    public function it_can_start_a_match(): void
    {
        $match = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $match->start();
        $match->refresh();

        $this->assertEquals('in_progress', $match->status);
        $this->assertNotNull($match->started_at);
    }

    /** @test */
    public function it_returns_display_name(): void
    {
        $this->team1->update(['name' => 'Les Champions']);
        $this->team2->update(['name' => 'Les Challengers']);

        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $this->assertEquals('Les Champions vs Les Challengers', $match->display_name);
    }

    /** @test */
    public function it_returns_score_display(): void
    {
        $pendingMatch = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $completedMatch = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'team1_score' => 13,
            'team2_score' => 8,
            'status' => 'completed',
        ]);

        $this->assertEquals('-', $pendingMatch->score_display);
        $this->assertEquals('13 - 8', $completedMatch->score_display);
    }

    /** @test */
    public function it_checks_completion_status(): void
    {
        $pendingMatch = CompetitionMatch::factory()->pending()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $completedMatch = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'status' => 'completed',
        ]);

        $this->assertFalse($pendingMatch->is_completed);
        $this->assertTrue($pendingMatch->is_pending);

        $this->assertTrue($completedMatch->is_completed);
        $this->assertFalse($completedMatch->is_pending);
    }

    /** @test */
    public function it_returns_available_phases(): void
    {
        $phases = CompetitionMatch::phases();

        $this->assertArrayHasKey('poules', $phases);
        $this->assertArrayHasKey('16eme', $phases);
        $this->assertArrayHasKey('8eme', $phases);
        $this->assertArrayHasKey('quart', $phases);
        $this->assertArrayHasKey('demi', $phases);
        $this->assertArrayHasKey('petite_finale', $phases);
        $this->assertArrayHasKey('finale', $phases);
    }

    /** @test */
    public function it_belongs_to_competition(): void
    {
        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $this->assertEquals($this->competition->id, $match->competition->id);
    }

    /** @test */
    public function it_belongs_to_teams(): void
    {
        $match = CompetitionMatch::factory()->create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);

        $this->assertEquals($this->team1->id, $match->team1->id);
        $this->assertEquals($this->team2->id, $match->team2->id);
    }
}

<?php

namespace Tests\Feature\Competition;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\CompetitionType;
use App\Enums\Plan;
use App\Models\Competition;
use App\Models\CompetitionMatch;
use App\Models\CompetitionTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchScoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Competition $competition;

    protected CompetitionTeam $team1;

    protected CompetitionTeam $team2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $this->competition = $this->user->competitions()->create([
            'name' => 'Test Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'status' => CompetitionStatus::IN_PROGRESS,
            'date' => now(),
        ]);

        $this->team1 = $this->competition->teams()->create([
            'name' => 'Team 1',
            'team_number' => 1,
            'wins' => 0,
            'losses' => 0,
            'points_for' => 0,
            'points_against' => 0,
        ]);

        $this->team2 = $this->competition->teams()->create([
            'name' => 'Team 2',
            'team_number' => 2,
            'wins' => 0,
            'losses' => 0,
            'points_for' => 0,
            'points_against' => 0,
        ]);
    }

    public function test_match_can_be_created(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('competition_matches', [
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
        ]);
    }

    public function test_match_can_be_started(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'pending',
        ]);

        $match->start();

        $this->assertEquals('in_progress', $match->fresh()->status);
        $this->assertNotNull($match->fresh()->started_at);
    }

    public function test_match_completion_determines_winner(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'in_progress',
        ]);

        $match->complete(13, 7);

        $match->refresh();

        $this->assertEquals('completed', $match->status);
        $this->assertEquals(13, $match->team1_score);
        $this->assertEquals(7, $match->team2_score);
        $this->assertEquals($this->team1->id, $match->winner_team_id);
    }

    public function test_match_completion_updates_team_stats(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'in_progress',
        ]);

        $match->completeWithWinner(13, 7, $this->team1->id);

        $this->team1->refresh();
        $this->team2->refresh();

        $this->assertEquals(1, $this->team1->wins);
        $this->assertEquals(0, $this->team1->losses);
        $this->assertEquals(13, $this->team1->points_for);
        $this->assertEquals(7, $this->team1->points_against);

        $this->assertEquals(0, $this->team2->wins);
        $this->assertEquals(1, $this->team2->losses);
        $this->assertEquals(7, $this->team2->points_for);
        $this->assertEquals(13, $this->team2->points_against);
    }

    public function test_match_score_can_be_reset(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'completed',
            'team1_score' => 13,
            'team2_score' => 7,
            'winner_team_id' => $this->team1->id,
        ]);

        // Update team stats first
        $this->team1->update(['wins' => 1, 'points_for' => 13, 'points_against' => 7]);
        $this->team2->update(['losses' => 1, 'points_for' => 7, 'points_against' => 13]);

        $match->resetScore();

        $match->refresh();

        $this->assertEquals('pending', $match->status);
        $this->assertNull($match->team1_score);
        $this->assertNull($match->team2_score);
        $this->assertNull($match->winner_team_id);
    }

    public function test_match_is_past_detection(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'completed',
        ]);

        $this->assertTrue($match->is_completed);
        $this->assertFalse($match->is_pending);
    }

    public function test_score_display_format(): void
    {
        $match = CompetitionMatch::create([
            'competition_id' => $this->competition->id,
            'team1_id' => $this->team1->id,
            'team2_id' => $this->team2->id,
            'round' => 1,
            'match_number' => 1,
            'phase' => 'poules',
            'status' => 'completed',
            'team1_score' => 13,
            'team2_score' => 8,
        ]);

        $this->assertEquals('13 - 8', $match->score_display);
    }
}

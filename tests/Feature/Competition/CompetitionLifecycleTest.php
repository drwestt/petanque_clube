<?php

namespace Tests\Feature\Competition;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\CompetitionType;
use App\Enums\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'plan' => Plan::CLUB,
            'plan_expires_at' => now()->addMonth(),
        ]);
    }

    public function test_competition_can_be_created(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'Test Competition',
            'type' => CompetitionType::MEMBERS_ONLY,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'status' => CompetitionStatus::DRAFT,
            'date' => now()->addWeek(),
        ]);

        $this->assertDatabaseHas('competitions', [
            'name' => 'Test Competition',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_competition_starts_in_draft_status(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'Draft Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::TRIPLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $this->assertEquals(CompetitionStatus::DRAFT, $competition->status);
    }

    public function test_competition_can_start_registration(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'Registration Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_MELEE,
            'status' => CompetitionStatus::DRAFT,
            'date' => now()->addWeek(),
        ]);

        $competition->startRegistration();

        $this->assertEquals(CompetitionStatus::REGISTRATION, $competition->fresh()->status);
    }

    public function test_competition_can_be_started(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'In Progress Competition',
            'type' => CompetitionType::MEMBERS_ONLY,
            'format' => CompetitionFormat::TETE_A_TETE,
            'status' => CompetitionStatus::REGISTRATION,
            'date' => now(),
        ]);

        $competition->startCompetition();

        $this->assertEquals(CompetitionStatus::IN_PROGRESS, $competition->fresh()->status);
    }

    public function test_competition_can_be_completed(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'Completed Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'status' => CompetitionStatus::IN_PROGRESS,
            'date' => now(),
        ]);

        $competition->complete();

        $this->assertEquals(CompetitionStatus::COMPLETED, $competition->fresh()->status);
    }

    public function test_team_size_is_derived_from_format(): void
    {
        $tete = $this->user->competitions()->create([
            'name' => 'Tete a Tete',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::TETE_A_TETE,
            'date' => now()->addWeek(),
        ]);

        $doublette = $this->user->competitions()->create([
            'name' => 'Doublette',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $triplette = $this->user->competitions()->create([
            'name' => 'Triplette',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::TRIPLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $this->assertEquals(1, $tete->team_size);
        $this->assertEquals(2, $doublette->team_size);
        $this->assertEquals(3, $triplette->team_size);
    }

    public function test_suggested_poules_count(): void
    {
        $competition = $this->user->competitions()->create([
            'name' => 'Poules Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'status' => CompetitionStatus::REGISTRATION,
            'date' => now()->addWeek(),
        ]);

        // Add teams
        for ($i = 1; $i <= 12; $i++) {
            $competition->teams()->create([
                'name' => "Team $i",
                'team_number' => $i,
            ]);
        }

        // 12 teams should suggest 3-4 poules (3-4 teams per poule)
        $suggested = $competition->suggestedPoulesCount();
        $this->assertGreaterThanOrEqual(3, $suggested);
        $this->assertLessThanOrEqual(4, $suggested);
    }

    public function test_is_melee_returns_correct_value(): void
    {
        $melee = $this->user->competitions()->create([
            'name' => 'Melee Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_MELEE,
            'date' => now()->addWeek(),
        ]);

        $choisi = $this->user->competitions()->create([
            'name' => 'Choisi Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $this->assertTrue($melee->is_melee);
        $this->assertFalse($choisi->is_melee);
    }

    public function test_is_mixte_returns_correct_value(): void
    {
        $mixte = $this->user->competitions()->create([
            'name' => 'Mixte Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_MIXTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $nonMixte = $this->user->competitions()->create([
            'name' => 'Non Mixte Competition',
            'type' => CompetitionType::OPEN,
            'format' => CompetitionFormat::DOUBLETTE_CHOISI,
            'date' => now()->addWeek(),
        ]);

        $this->assertTrue($mixte->is_mixte);
        $this->assertFalse($nonMixte->is_mixte);
    }
}

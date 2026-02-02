<?php

namespace Tests\Unit\Enums;

use App\Enums\CompetitionFormat;
use Tests\TestCase;

class CompetitionFormatTest extends TestCase
{
    public function test_tete_a_tete_has_team_size_one(): void
    {
        $this->assertEquals(1, CompetitionFormat::TETE_A_TETE->teamSize());
    }

    public function test_doublette_has_team_size_two(): void
    {
        $this->assertEquals(2, CompetitionFormat::DOUBLETTE_CHOISI->teamSize());
        $this->assertEquals(2, CompetitionFormat::DOUBLETTE_MELEE->teamSize());
        $this->assertEquals(2, CompetitionFormat::DOUBLETTE_MIXTE_CHOISI->teamSize());
        $this->assertEquals(2, CompetitionFormat::DOUBLETTE_MIXTE_MELEE->teamSize());
    }

    public function test_triplette_has_team_size_three(): void
    {
        $this->assertEquals(3, CompetitionFormat::TRIPLETTE_CHOISI->teamSize());
        $this->assertEquals(3, CompetitionFormat::TRIPLETTE_MELEE->teamSize());
        $this->assertEquals(3, CompetitionFormat::TRIPLETTE_MIXTE_CHOISI->teamSize());
        $this->assertEquals(3, CompetitionFormat::TRIPLETTE_MIXTE_MELEE->teamSize());
    }

    public function test_melee_formats_are_detected(): void
    {
        $this->assertFalse(CompetitionFormat::DOUBLETTE_CHOISI->isMelee());
        $this->assertTrue(CompetitionFormat::DOUBLETTE_MELEE->isMelee());
        $this->assertFalse(CompetitionFormat::TRIPLETTE_CHOISI->isMelee());
        $this->assertTrue(CompetitionFormat::TRIPLETTE_MELEE->isMelee());
    }

    public function test_mixte_formats_are_detected(): void
    {
        $this->assertFalse(CompetitionFormat::DOUBLETTE_CHOISI->isMixte());
        $this->assertTrue(CompetitionFormat::DOUBLETTE_MIXTE_CHOISI->isMixte());
        $this->assertFalse(CompetitionFormat::TRIPLETTE_MELEE->isMixte());
        $this->assertTrue(CompetitionFormat::TRIPLETTE_MIXTE_MELEE->isMixte());
    }

    public function test_all_formats_have_labels(): void
    {
        foreach (CompetitionFormat::cases() as $format) {
            $this->assertNotEmpty($format->label());
            $this->assertNotEmpty($format->shortLabel());
        }
    }

    public function test_grouped_options_returns_array(): void
    {
        $options = CompetitionFormat::groupedOptions();

        $this->assertIsArray($options);
        $this->assertNotEmpty($options);
    }
}

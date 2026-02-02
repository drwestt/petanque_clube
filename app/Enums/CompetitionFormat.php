<?php

namespace App\Enums;

enum CompetitionFormat: string
{
    // 1 vs 1
    case TETE_A_TETE = 'tete_a_tete';

    // 2 vs 2
    case DOUBLETTE_CHOISI = 'doublette_choisi';
    case DOUBLETTE_MELEE = 'doublette_melee';
    case DOUBLETTE_MIXTE_CHOISI = 'doublette_mixte_choisi';
    case DOUBLETTE_MIXTE_MELEE = 'doublette_mixte_melee';

    // 3 vs 3
    case TRIPLETTE_CHOISI = 'triplette_choisi';
    case TRIPLETTE_MELEE = 'triplette_melee';
    case TRIPLETTE_MIXTE_CHOISI = 'triplette_mixte_choisi';
    case TRIPLETTE_MIXTE_MELEE = 'triplette_mixte_melee';

    public function label(): string
    {
        return match ($this) {
            self::TETE_A_TETE => __('sport.format_tete_a_tete'),
            self::DOUBLETTE_CHOISI => __('sport.format_doublette_choisi'),
            self::DOUBLETTE_MELEE => __('sport.format_doublette_melee'),
            self::DOUBLETTE_MIXTE_CHOISI => __('sport.format_doublette_mixte_choisi'),
            self::DOUBLETTE_MIXTE_MELEE => __('sport.format_doublette_mixte_melee'),
            self::TRIPLETTE_CHOISI => __('sport.format_triplette_choisi'),
            self::TRIPLETTE_MELEE => __('sport.format_triplette_melee'),
            self::TRIPLETTE_MIXTE_CHOISI => __('sport.format_triplette_mixte_choisi'),
            self::TRIPLETTE_MIXTE_MELEE => __('sport.format_triplette_mixte_melee'),
        };
    }

    public function shortLabel(): string
    {
        $size = $this->teamSize();
        $type = $this->isMelee() ? 'M' : 'C';
        $mixte = $this->isMixte() ? 'x' : '';

        return match ($size) {
            1 => '1v1',
            2 => "2v2{$mixte} {$type}",
            3 => "3v3{$mixte} {$type}",
        };
    }

    public function teamSize(): int
    {
        return match ($this) {
            self::TETE_A_TETE => 1,
            self::DOUBLETTE_CHOISI, self::DOUBLETTE_MELEE, self::DOUBLETTE_MIXTE_CHOISI, self::DOUBLETTE_MIXTE_MELEE => 2,
            self::TRIPLETTE_CHOISI, self::TRIPLETTE_MELEE, self::TRIPLETTE_MIXTE_CHOISI, self::TRIPLETTE_MIXTE_MELEE => 3,
        };
    }

    public function isMelee(): bool
    {
        return match ($this) {
            self::DOUBLETTE_MELEE, self::DOUBLETTE_MIXTE_MELEE, self::TRIPLETTE_MELEE, self::TRIPLETTE_MIXTE_MELEE => true,
            default => false,
        };
    }

    public function isMixte(): bool
    {
        return match ($this) {
            self::DOUBLETTE_MIXTE_CHOISI, self::DOUBLETTE_MIXTE_MELEE, self::TRIPLETTE_MIXTE_CHOISI, self::TRIPLETTE_MIXTE_MELEE => true,
            default => false,
        };
    }

    public function description(): string
    {
        $size = $this->teamSize();
        $melee = $this->isMelee() ? __('sport.random_teams') : __('sport.chosen_teams');
        $mixte = $this->isMixte() ? __('sport.mixed_gender') : '';

        return "{$size}vs{$size} - {$melee}".($mixte ? " ({$mixte})" : '');
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(
            fn (self $case) => [$case->value => $case->label()]
        )->toArray();
    }

    public static function groupedOptions(): array
    {
        return [
            __('sport.format_group_solo') => [
                self::TETE_A_TETE->value => self::TETE_A_TETE->label(),
            ],
            __('sport.format_group_doublette') => [
                self::DOUBLETTE_CHOISI->value => self::DOUBLETTE_CHOISI->label(),
                self::DOUBLETTE_MELEE->value => self::DOUBLETTE_MELEE->label(),
                self::DOUBLETTE_MIXTE_CHOISI->value => self::DOUBLETTE_MIXTE_CHOISI->label(),
                self::DOUBLETTE_MIXTE_MELEE->value => self::DOUBLETTE_MIXTE_MELEE->label(),
            ],
            __('sport.format_group_triplette') => [
                self::TRIPLETTE_CHOISI->value => self::TRIPLETTE_CHOISI->label(),
                self::TRIPLETTE_MELEE->value => self::TRIPLETTE_MELEE->label(),
                self::TRIPLETTE_MIXTE_CHOISI->value => self::TRIPLETTE_MIXTE_CHOISI->label(),
                self::TRIPLETTE_MIXTE_MELEE->value => self::TRIPLETTE_MIXTE_MELEE->label(),
            ],
        ];
    }
}

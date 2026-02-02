<?php

namespace App\Enums;

enum CompetitionType: string
{
    case OPEN = 'open';
    case MEMBERS_ONLY = 'members_only';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => __('sport.competition_type_open'),
            self::MEMBERS_ONLY => __('sport.competition_type_members'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::OPEN => __('sport.competition_type_open_desc'),
            self::MEMBERS_ONLY => __('sport.competition_type_members_desc'),
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(
            fn (self $case) => [$case->value => $case->label()]
        )->toArray();
    }
}

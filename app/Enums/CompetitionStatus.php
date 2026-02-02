<?php

namespace App\Enums;

enum CompetitionStatus: string
{
    case DRAFT = 'draft';
    case REGISTRATION = 'registration';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => __('sport.status_draft'),
            self::REGISTRATION => __('sport.status_registration'),
            self::IN_PROGRESS => __('sport.status_in_progress'),
            self::COMPLETED => __('sport.status_completed'),
            self::ARCHIVED => __('sport.status_archived'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::REGISTRATION => 'info',
            self::IN_PROGRESS => 'warning',
            self::COMPLETED => 'success',
            self::ARCHIVED => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DRAFT => 'heroicon-o-pencil',
            self::REGISTRATION => 'heroicon-o-user-plus',
            self::IN_PROGRESS => 'heroicon-o-play',
            self::COMPLETED => 'heroicon-o-check-circle',
            self::ARCHIVED => 'heroicon-o-archive-box',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(
            fn (self $case) => [$case->value => $case->label()]
        )->toArray();
    }
}

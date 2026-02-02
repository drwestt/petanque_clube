<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Page;

class Help extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?int $navigationSort = 99;

    protected static string $view = 'filament.app.pages.help';

    public static function getNavigationLabel(): string
    {
        return __('sport.help');
    }

    public function getTitle(): string
    {
        return __('sport.help_center');
    }

    public static function getNavigationGroup(): ?string
    {
        return null;
    }
}

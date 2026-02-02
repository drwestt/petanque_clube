<?php

namespace App\Filament\App\Pages;

use App\Enums\Plan;
use Filament\Pages\Page;

class Upgrade extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-rocket-launch';

    protected static ?int $navigationSort = 99;

    protected static string $view = 'filament.app.pages.upgrade';

    public static function getNavigationLabel(): string
    {
        return __('sport.upgrade');
    }

    public function getTitle(): string
    {
        return __('sport.upgrade_to_pro');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->isFree() ?? true;
    }

    public function getFreeLimits(): array
    {
        return Plan::freeLimits();
    }

    public function getProFeatures(): array
    {
        return Plan::proFeatures();
    }

    public function getProPrice(): float
    {
        return Plan::proPrice();
    }

    public function getUserLimits(): array
    {
        return auth()->user()->getRemainingLimits();
    }

    public function getContactEmail(): string
    {
        return config('app.contact_email', 'contact@example.com');
    }
}

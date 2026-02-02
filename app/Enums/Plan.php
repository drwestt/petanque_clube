<?php

namespace App\Enums;

enum Plan: string
{
    case FREE = 'free';
    case CLUB = 'club';
    case PRO = 'pro';

    public function label(): string
    {
        return match ($this) {
            self::FREE => __('sport.plan_free'),
            self::CLUB => __('sport.plan_club'),
            self::PRO => __('sport.plan_pro'),
        };
    }

    /**
     * Limites du plan gratuit
     * - Essai de l'application
     * - 20 membres max
     * - Pas d'accès aux fonctionnalités avancées
     */
    public static function freeLimits(): array
    {
        return [
            'max_members' => 20,
            'max_seasons' => 2,
            'max_lockers' => 10,
            'budget_access' => false,
            'budget_print' => false,
            'teams_access' => false,
            'competitions_access' => false,
            'stock_access' => false,
            'can_export' => false,
            'can_print_cards' => false,
        ];
    }

    /**
     * Limites du plan Club
     * - Pour les clubs moyens (80-150 membres typiquement en France)
     * - 200 membres max
     * - Accès Budget, Équipes, Concours, Stock
     */
    public static function clubLimits(): array
    {
        return [
            'max_members' => 200,
            'max_seasons' => 10,
            'max_lockers' => 100,
            'budget_access' => true,
            'budget_print' => true,
            'teams_access' => true,
            'competitions_access' => true,
            'stock_access' => true,
            'can_export' => true,
            'can_print_cards' => true,
        ];
    }

    /**
     * Fonctionnalités du plan Pro
     * - Pour les grands clubs
     * - Tout illimité
     */
    public static function proFeatures(): array
    {
        return [
            'max_members' => PHP_INT_MAX,
            'max_seasons' => PHP_INT_MAX,
            'max_lockers' => PHP_INT_MAX,
            'budget_access' => true,
            'budget_print' => true,
            'teams_access' => true,
            'competitions_access' => true,
            'stock_access' => true,
            'can_export' => true,
            'can_print_cards' => true,
            'email_notifications' => true,
            'priority_support' => true,
            'api_access' => true,
            'multi_admin' => true,
        ];
    }

    /**
     * Get limits for this plan
     */
    public function getLimits(): array
    {
        return match ($this) {
            self::FREE => self::freeLimits(),
            self::CLUB => self::clubLimits(),
            self::PRO => self::proFeatures(),
        };
    }

    /**
     * Check if plan has a specific feature
     */
    public function hasFeature(string $feature): bool
    {
        return $this->getLimits()[$feature] ?? false;
    }

    /**
     * Get max value for a limit
     */
    public function getLimit(string $limit): int
    {
        $value = $this->getLimits()[$limit] ?? 0;

        return is_int($value) ? $value : ($value ? PHP_INT_MAX : 0);
    }

    /**
     * Prix du plan Club (par mois)
     */
    public static function clubPrice(): float
    {
        return (float) config('app.club_price', 14.99);
    }

    /**
     * Prix du plan Pro (par mois)
     */
    public static function proPrice(): float
    {
        return (float) config('app.pro_price', 19.99);
    }

    /**
     * Check if plan is paid
     */
    public function isPaid(): bool
    {
        return $this !== self::FREE;
    }

    /**
     * Get all plans for display
     */
    public static function allPlans(): array
    {
        return [
            self::FREE->value => [
                'name' => self::FREE->label(),
                'price' => 0,
                'limits' => self::freeLimits(),
                'description' => __('sport.plan_free_desc'),
            ],
            self::CLUB->value => [
                'name' => self::CLUB->label(),
                'price' => self::clubPrice(),
                'limits' => self::clubLimits(),
                'description' => __('sport.plan_club_desc'),
            ],
            self::PRO->value => [
                'name' => self::PRO->label(),
                'price' => self::proPrice(),
                'limits' => self::proFeatures(),
                'description' => __('sport.plan_pro_desc'),
            ],
        ];
    }
}

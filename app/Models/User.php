<?php

namespace App\Models;

use App\Enums\Plan;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'club_name',
        'sport_type',
        'terrains_count',
        'default_license_price',
        'default_locker_price',
        'default_card_price',
        'license_in_budget',
        'locker_in_budget',
        'card_in_budget',
        'points_per_win',
        'timezone',
        'plan',
        'plan_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'default_license_price' => 'decimal:2',
        'default_locker_price' => 'decimal:2',
        'default_card_price' => 'decimal:2',
        'license_in_budget' => 'boolean',
        'locker_in_budget' => 'boolean',
        'card_in_budget' => 'boolean',
        'points_per_win' => 'integer',
        'plan' => Plan::class,
        'plan_expires_at' => 'datetime',
    ];

    /**
     * Members relationship
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * Board members relationship
     */
    public function boardMembers(): HasMany
    {
        return $this->hasMany(BoardMember::class);
    }

    /**
     * Seasons relationship
     */
    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }

    /**
     * Lockers relationship
     */
    public function lockers(): HasMany
    {
        return $this->hasMany(Locker::class);
    }

    /**
     * App settings relationship
     */
    public function appSettings(): HasMany
    {
        return $this->hasMany(AppSettings::class);
    }

    /**
     * Transactions relationship
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Teams relationship
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * Competitions relationship
     */
    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class);
    }

    /**
     * Products relationship
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Competition templates relationship
     */
    public function competitionTemplates(): HasMany
    {
        return $this->hasMany(CompetitionTemplate::class);
    }

    /**
     * Terrains relationship
     */
    public function terrains(): HasMany
    {
        return $this->hasMany(Terrain::class);
    }

    /**
     * Calculate max teams based on terrains count
     */
    public function getMaxTeamsForCompetition(): int
    {
        return ($this->terrains_count ?? 10) * 2;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    /**
     * Get the active plan (considering expiration)
     */
    public function activePlan(): Plan
    {
        // Check if plan is paid and not expired
        if ($this->plan !== Plan::FREE) {
            if ($this->plan_expires_at === null || $this->plan_expires_at->isFuture()) {
                return $this->plan;
            }
        }

        return Plan::FREE;
    }

    /**
     * Check if user has Pro plan
     */
    public function isPro(): bool
    {
        return $this->activePlan() === Plan::PRO;
    }

    /**
     * Check if user has Club plan
     */
    public function isClub(): bool
    {
        return $this->activePlan() === Plan::CLUB;
    }

    /**
     * Check if user has a paid plan (Club or Pro)
     */
    public function isPaid(): bool
    {
        return $this->activePlan()->isPaid();
    }

    /**
     * Check if user has Free plan
     */
    public function isFree(): bool
    {
        return $this->activePlan() === Plan::FREE;
    }

    /**
     * Check if current session is a board member
     */
    public static function isBoardMemberSession(): bool
    {
        return session()->has('board_member_id');
    }

    /**
     * Get the current board member if logged in as one
     */
    public static function getCurrentBoardMember(): ?BoardMember
    {
        $boardMemberId = session('board_member_id');
        if (! $boardMemberId) {
            return null;
        }

        return BoardMember::find($boardMemberId);
    }

    /**
     * Check if current session can access budget
     * Returns true if: owner OR board member with budget access
     */
    public static function canAccessBudget(): bool
    {
        // Si pas connecté en tant que membre du bureau, c'est le propriétaire
        if (! self::isBoardMemberSession()) {
            return true;
        }

        // Si membre du bureau, vérifier la permission
        return session('board_member_can_access_budget', false);
    }

    /**
     * Check if user can create more members
     */
    public function canCreateMember(): bool
    {
        $limit = $this->activePlan()->getLimit('max_members');

        return $this->members()->count() < $limit;
    }

    /**
     * Check if user can create more lockers
     */
    public function canCreateLocker(): bool
    {
        $limit = $this->activePlan()->getLimit('max_lockers');

        return $this->lockers()->count() < $limit;
    }

    /**
     * Check if user can create more seasons
     */
    public function canCreateSeason(): bool
    {
        $limit = $this->activePlan()->getLimit('max_seasons');

        return $this->seasons()->count() < $limit;
    }

    /**
     * Check if user has a specific feature
     */
    public function hasFeature(string $feature): bool
    {
        return $this->activePlan()->hasFeature($feature);
    }

    /**
     * Get plan limits
     */
    public function getPlanLimits(): array
    {
        return $this->activePlan()->getLimits();
    }

    /**
     * Get remaining counts for current plan
     */
    public function getRemainingLimits(): array
    {
        $limits = $this->activePlan()->getLimits();

        return [
            'members' => max(0, $limits['max_members'] - $this->members()->count()),
            'seasons' => max(0, $limits['max_seasons'] - $this->seasons()->count()),
            'lockers' => max(0, $limits['max_lockers'] - $this->lockers()->count()),
        ];
    }

    /**
     * Get current active season
     */
    public function currentSeason(): ?Season
    {
        return $this->seasons()->where('is_current', true)->first();
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\CustomVerifyEmail);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'birth_date' => 'date',
        'license_expiry' => 'date',
        'joined_at' => 'date',
        'is_licensed' => 'boolean',
        'has_locker' => 'boolean',
        'has_member_card' => 'boolean',
        'is_active' => 'boolean',
        'archived_at' => 'datetime',
    ];

    /**
     * Scope pour les membres actifs (non archivés)
     */
    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope pour les anciens membres (archivés)
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Archiver le membre
     */
    public function archive(): bool
    {
        return $this->update(['archived_at' => now()]);
    }

    /**
     * Restaurer le membre
     */
    public function restore(): bool
    {
        return $this->update(['archived_at' => null]);
    }

    /**
     * Vérifier si le membre est archivé
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function seasonMembers(): HasMany
    {
        return $this->hasMany(SeasonMember::class);
    }

    public function seasons()
    {
        return $this->belongsToMany(Season::class, 'season_members')
            ->withPivot([
                'has_license', 'has_locker', 'has_card',
                'total_amount', 'amount_paid', 'payment_status',
            ])
            ->withTimestamps();
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get age from birth date
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    /**
     * Check if license is expired
     */
    public function isLicenseExpired(): bool
    {
        if (! $this->is_licensed || ! $this->license_expiry) {
            return false;
        }

        return $this->license_expiry->isPast();
    }

    /**
     * Get win rate
     */
    public function getWinRateAttribute(): float
    {
        if ($this->games_played === 0) {
            return 0;
        }

        return round(($this->games_won / $this->games_played) * 100, 1);
    }

    /**
     * Get subscription for current season
     */
    public function currentSubscription()
    {
        return $this->subscriptions()
            ->whereHas('season', fn ($q) => $q->where('is_current', true))
            ->first();
    }

    /**
     * Check if subscription is paid for current season
     */
    public function isPaidForCurrentSeason(): bool
    {
        $subscription = $this->currentSubscription();

        return $subscription && $subscription->status === 'paid';
    }

    /**
     * Positions pour la pétanque
     */
    public static function getPositions(): array
    {
        return [
            'pointeur' => __('sport.position_pointeur'),
            'tireur' => __('sport.position_tireur'),
            'milieu' => __('sport.position_milieu'),
        ];
    }
}

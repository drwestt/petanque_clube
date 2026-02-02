<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'subscription_price' => 'decimal:2',
        'is_current' => 'boolean',
    ];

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

    public function members()
    {
        return $this->belongsToMany(Member::class, 'season_members')
            ->withPivot([
                'has_license', 'has_locker', 'has_card',
                'license_amount', 'locker_amount', 'card_amount',
                'total_amount', 'amount_paid', 'payment_status',
                'payment_method', 'paid_at', 'notes',
            ])
            ->withTimestamps();
    }

    /**
     * Copy season with members to a new season
     */
    public function copyToNewSeason(string $newName, $startDate, $endDate): Season
    {
        // Create new season
        $newSeason = self::create([
            'user_id' => $this->user_id,
            'name' => $newName,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_current' => false,
        ]);

        // Copy members with their options (but reset payment)
        foreach ($this->seasonMembers as $sm) {
            SeasonMember::create([
                'season_id' => $newSeason->id,
                'member_id' => $sm->member_id,
                'has_license' => $sm->has_license,
                'has_locker' => $sm->has_locker,
                'has_card' => $sm->has_card,
                'license_amount' => $sm->license_amount,
                'locker_amount' => $sm->locker_amount,
                'card_amount' => $sm->card_amount,
                'total_amount' => $sm->total_amount,
                'amount_paid' => 0,
                'payment_status' => 'pending',
            ]);
        }

        return $newSeason;
    }

    /**
     * Set this season as current and unset others
     */
    public function setAsCurrent(): void
    {
        // Unset all other seasons for this user
        static::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_current' => false]);

        $this->update(['is_current' => true]);
    }

    /**
     * Get total collected amount
     */
    public function getTotalCollectedAttribute(): float
    {
        return (float) $this->seasonMembers()->sum('amount_paid');
    }

    /**
     * Get total expected amount
     */
    public function getTotalExpectedAttribute(): float
    {
        return (float) $this->seasonMembers()->sum('total_amount');
    }

    /**
     * Get collection rate
     */
    public function getCollectionRateAttribute(): float
    {
        $expected = $this->total_expected;
        if ($expected === 0.0) {
            return 0;
        }

        return round(($this->total_collected / $expected) * 100, 1);
    }

    /**
     * Get number of members subscribed
     */
    public function getMembersCountAttribute(): int
    {
        return $this->seasonMembers()->count();
    }

    /**
     * Get number of paid subscriptions
     */
    public function getPaidCountAttribute(): int
    {
        return $this->seasonMembers()->where('payment_status', 'paid')->count();
    }
}

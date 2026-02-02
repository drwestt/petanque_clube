<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppSettings extends Model
{
    protected $guarded = [];

    protected $casts = [
        'default_license_price' => 'decimal:2',
        'default_locker_price' => 'decimal:2',
        'default_card_price' => 'decimal:2',
    ];

    /**
     * User relationship
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get settings for a user, creating defaults if needed
     */
    public static function forUser(int $userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'default_license_price' => 0,
                'default_locker_price' => 0,
                'default_card_price' => 0,
            ]
        );
    }
}

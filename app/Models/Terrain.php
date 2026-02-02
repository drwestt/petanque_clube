<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Terrain extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(CompetitionMatch::class);
    }

    /**
     * Get display name
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->name) {
            return "Terrain {$this->number} - {$this->name}";
        }

        return "Terrain {$this->number}";
    }

    /**
     * Generate terrains for a user
     */
    public static function generateForUser(int $userId, int $count, string $prefix = ''): array
    {
        $terrains = [];

        for ($i = 1; $i <= $count; $i++) {
            $number = $prefix ? "{$prefix}{$i}" : (string) $i;

            $terrain = self::firstOrCreate(
                ['user_id' => $userId, 'number' => $number],
                [
                    'name' => $number, // Le nom est égal au numéro par défaut
                    'sort_order' => $i,
                    'is_active' => true,
                ]
            );

            $terrains[] = $terrain;
        }

        return $terrains;
    }
}

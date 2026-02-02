<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TransactionCategory extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get active categories by type
     */
    public static function getByType(string $type): array
    {
        return Cache::remember("transaction_categories_{$type}", 3600, function () use ($type) {
            return static::where('type', $type)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->pluck('label', 'key')
                ->toArray();
        });
    }

    /**
     * Clear categories cache
     */
    public static function clearCache(): void
    {
        Cache::forget('transaction_categories_income');
        Cache::forget('transaction_categories_expense');
    }

    /**
     * Boot method to clear cache on changes
     */
    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }
}

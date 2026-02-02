<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Language extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'is_active',
        'is_default',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public static function getActive()
    {
        return Cache::remember('languages.active', 3600, function () {
            return static::where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });
    }

    public static function getDefault(): ?self
    {
        return Cache::remember('languages.default', 3600, function () {
            return static::where('is_default', true)->first()
                ?? static::where('is_active', true)->first();
        });
    }

    public static function getActiveCodes(): array
    {
        return static::getActive()->pluck('code')->toArray();
    }

    public static function clearCache(): void
    {
        Cache::forget('languages.active');
        Cache::forget('languages.default');
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }
}

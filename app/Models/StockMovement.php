<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get total value of movement
     */
    public function getTotalValueAttribute(): float
    {
        return abs($this->quantity) * ($this->unit_price ?? 0);
    }

    /**
     * Get type label
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'in' => __('sport.stock_in'),
            'out' => __('sport.stock_out'),
            'adjustment' => __('sport.stock_adjustment'),
            'loss' => __('sport.stock_loss'),
            default => $this->type,
        };
    }

    /**
     * Movement types
     */
    public static function types(): array
    {
        return [
            'in' => __('sport.stock_in'),
            'out' => __('sport.stock_out'),
            'adjustment' => __('sport.stock_adjustment'),
            'loss' => __('sport.stock_loss'),
        ];
    }
}

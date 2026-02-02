<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity_in_stock' => 'integer',
        'min_stock_alert' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Check if stock is low
     */
    public function isLowStock(): bool
    {
        return $this->quantity_in_stock <= $this->min_stock_alert;
    }

    /**
     * Check if out of stock
     */
    public function isOutOfStock(): bool
    {
        return $this->quantity_in_stock <= 0;
    }

    /**
     * Get stock status
     */
    public function getStockStatusAttribute(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }
        if ($this->isLowStock()) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    /**
     * Get profit margin
     */
    public function getProfitMarginAttribute(): float
    {
        if ($this->purchase_price <= 0) {
            return 100;
        }

        return round((($this->selling_price - $this->purchase_price) / $this->purchase_price) * 100, 1);
    }

    /**
     * Get stock value
     */
    public function getStockValueAttribute(): float
    {
        return $this->quantity_in_stock * $this->purchase_price;
    }

    /**
     * Add stock
     */
    public function addStock(int $quantity, ?float $unitPrice = null, ?string $reason = null, ?int $transactionId = null): StockMovement
    {
        $this->increment('quantity_in_stock', $quantity);

        return $this->movements()->create([
            'user_id' => auth()->id(),
            'type' => 'in',
            'quantity' => $quantity,
            'unit_price' => $unitPrice ?? $this->purchase_price,
            'reason' => $reason ?? 'Achat de stock',
            'transaction_id' => $transactionId,
        ]);
    }

    /**
     * Remove stock (sale)
     */
    public function removeStock(int $quantity, ?float $unitPrice = null, ?string $reason = null, ?int $transactionId = null): ?StockMovement
    {
        if ($this->quantity_in_stock < $quantity) {
            return null;
        }

        $this->decrement('quantity_in_stock', $quantity);

        return $this->movements()->create([
            'user_id' => auth()->id(),
            'type' => 'out',
            'quantity' => $quantity,
            'unit_price' => $unitPrice ?? $this->selling_price,
            'reason' => $reason ?? 'Vente',
            'transaction_id' => $transactionId,
        ]);
    }

    /**
     * Adjust stock
     */
    public function adjustStock(int $newQuantity, string $reason): StockMovement
    {
        $difference = $newQuantity - $this->quantity_in_stock;
        $this->quantity_in_stock = $newQuantity;
        $this->save();

        return $this->movements()->create([
            'user_id' => auth()->id(),
            'type' => 'adjustment',
            'quantity' => $difference,
            'reason' => $reason,
        ]);
    }

    /**
     * Categories
     */
    public static function categories(): array
    {
        return [
            'drinks' => __('sport.cat_drinks'),
            'snacks' => __('sport.cat_snacks'),
            'equipment' => __('sport.cat_equipment'),
            'clothing' => __('sport.cat_clothing'),
            'other' => __('sport.other'),
        ];
    }

    /**
     * Units
     */
    public static function units(): array
    {
        return [
            'piece' => __('sport.unit_piece'),
            'bottle' => __('sport.unit_bottle'),
            'pack' => __('sport.unit_pack'),
            'box' => __('sport.unit_box'),
            'kg' => 'kg',
        ];
    }
}

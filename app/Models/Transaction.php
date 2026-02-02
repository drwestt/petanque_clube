<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /**
     * Get formatted amount with sign
     */
    public function getSignedAmountAttribute(): string
    {
        $sign = $this->type === 'income' ? '+' : '-';

        return $sign.' '.number_format($this->amount, 2, ',', ' ').' €';
    }

    /**
     * Income categories (dynamic from database)
     */
    public static function incomeCategories(): array
    {
        return TransactionCategory::getByType('income');
    }

    /**
     * Expense categories (dynamic from database)
     */
    public static function expenseCategories(): array
    {
        return TransactionCategory::getByType('expense');
    }

    /**
     * All categories by type
     */
    public static function categoriesByType(string $type): array
    {
        return TransactionCategory::getByType($type);
    }

    /**
     * Payment methods
     */
    public static function paymentMethods(): array
    {
        return [
            'cash' => 'Espèces',
            'check' => 'Chèque',
            'transfer' => 'Virement',
            'card' => 'Carte bancaire',
        ];
    }
}

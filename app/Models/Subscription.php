<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'paid_at' => 'date',
        'includes_license' => 'boolean',
        'includes_locker' => 'boolean',
        'includes_card' => 'boolean',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /**
     * Get remaining amount to pay
     */
    public function getRemainingAttribute(): float
    {
        return max(0, $this->amount - $this->amount_paid);
    }

    /**
     * Update status based on amount paid
     */
    public function updateStatus(): void
    {
        if ($this->amount_paid >= $this->amount) {
            $this->status = 'paid';
            $this->paid_at = $this->paid_at ?? now();
        } elseif ($this->amount_paid > 0) {
            $this->status = 'partial';
        } else {
            $this->status = 'pending';
        }
        $this->save();
    }

    /**
     * Record a payment
     */
    public function recordPayment(float $amount, ?string $method = null): void
    {
        $this->amount_paid += $amount;
        if ($method) {
            $this->payment_method = $method;
        }
        $this->updateStatus();
    }

    /**
     * Payment method options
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

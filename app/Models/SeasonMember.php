<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonMember extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'has_license' => 'boolean',
        'has_locker' => 'boolean',
        'has_card' => 'boolean',
        'license_amount' => 'decimal:2',
        'locker_amount' => 'decimal:2',
        'card_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get remaining amount
     */
    public function getRemainingAttribute(): float
    {
        return max(0, $this->total_amount - $this->amount_paid);
    }

    /**
     * Calculate total based on options
     */
    public function calculateTotal(User $user): void
    {
        $this->license_amount = $this->has_license ? ($user->default_license_price ?? 0) : 0;
        $this->locker_amount = $this->has_locker ? ($user->default_locker_price ?? 0) : 0;
        $this->card_amount = $this->has_card ? ($user->default_card_price ?? 0) : 0;
        $this->total_amount = $this->license_amount + $this->locker_amount + $this->card_amount;
    }

    /**
     * Record a payment and create budget transactions if needed
     */
    public function recordPayment(float $amount, ?string $method = null): void
    {
        $this->amount_paid += $amount;
        if ($method) {
            $this->payment_method = $method;
        }

        // Update status
        if ($this->amount_paid >= $this->total_amount) {
            $this->payment_status = 'paid';
            $this->paid_at = $this->paid_at ?? now();
        } elseif ($this->amount_paid > 0) {
            $this->payment_status = 'partial';
        }

        $this->save();

        // Create budget transactions
        $this->createBudgetTransactions($amount);
    }

    /**
     * Create budget transactions for payment
     */
    protected function createBudgetTransactions(float $paymentAmount): void
    {
        $user = $this->season->user;
        $member = $this->member;

        // Calculate proportion for each item
        $total = $this->total_amount;
        if ($total <= 0) {
            return;
        }

        // License
        if ($this->has_license && $this->license_amount > 0 && $user->license_in_budget) {
            $proportion = $this->license_amount / $total;
            $licensePayment = $paymentAmount * $proportion;

            Transaction::create([
                'user_id' => $user->id,
                'season_id' => $this->season_id,
                'type' => 'income',
                'category' => 'membership',
                'amount' => $licensePayment,
                'description' => "Licence - {$member->full_name}",
                'date' => now(),
                'payment_method' => $this->payment_method,
            ]);
        }

        // Locker
        if ($this->has_locker && $this->locker_amount > 0 && $user->locker_in_budget) {
            $proportion = $this->locker_amount / $total;
            $lockerPayment = $paymentAmount * $proportion;

            Transaction::create([
                'user_id' => $user->id,
                'season_id' => $this->season_id,
                'type' => 'income',
                'category' => 'membership',
                'amount' => $lockerPayment,
                'description' => "Casier - {$member->full_name}",
                'date' => now(),
                'payment_method' => $this->payment_method,
            ]);
        }

        // Card
        if ($this->has_card && $this->card_amount > 0 && $user->card_in_budget) {
            $proportion = $this->card_amount / $total;
            $cardPayment = $paymentAmount * $proportion;

            Transaction::create([
                'user_id' => $user->id,
                'season_id' => $this->season_id,
                'type' => 'income',
                'category' => 'membership',
                'amount' => $cardPayment,
                'description' => "Carte membre - {$member->full_name}",
                'date' => now(),
                'payment_method' => $this->payment_method,
            ]);
        }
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

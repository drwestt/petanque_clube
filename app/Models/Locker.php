<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Locker extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Check if locker is available
     */
    public function isAvailable(): bool
    {
        return $this->member_id === null;
    }

    /**
     * Assign locker to a member
     */
    public function assignTo(Member $member): void
    {
        $this->member_id = $member->id;
        $this->save();

        // Update member's has_locker flag
        $member->has_locker = true;
        $member->locker_number = $this->number;
        $member->save();
    }

    /**
     * Release locker
     */
    public function release(): void
    {
        if ($this->member) {
            $this->member->has_locker = false;
            $this->member->locker_number = null;
            $this->member->save();
        }

        $this->member_id = null;
        $this->save();
    }
}

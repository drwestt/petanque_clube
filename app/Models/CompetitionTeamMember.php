<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionTeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_team_id',
        'member_id',
        'external_first_name',
        'external_last_name',
        'external_position',
        'external_rating',
        'external_gender',
        'is_captain',
    ];

    protected $casts = [
        'is_captain' => 'boolean',
    ];

    // Relations
    public function team(): BelongsTo
    {
        return $this->belongsTo(CompetitionTeam::class, 'competition_team_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    // Accessors
    public function getDisplayNameAttribute(): string
    {
        if ($this->member_id && $this->member) {
            return $this->member->full_name;
        }

        return trim("{$this->external_first_name} {$this->external_last_name}");
    }

    public function getFirstNameAttribute(): string
    {
        return $this->member_id && $this->member
            ? $this->member->first_name
            : $this->external_first_name;
    }

    public function getLastNameAttribute(): string
    {
        return $this->member_id && $this->member
            ? $this->member->last_name
            : $this->external_last_name;
    }

    public function getPositionAttribute(): ?string
    {
        return $this->member_id && $this->member
            ? $this->member->position
            : $this->external_position;
    }

    public function getRatingAttribute(): int
    {
        return $this->member_id && $this->member
            ? ($this->member->rating ?? 0)
            : ($this->external_rating ?? 0);
    }

    public function getGenderAttribute(): ?string
    {
        return $this->member_id && $this->member
            ? $this->member->gender
            : $this->external_gender;
    }

    public function getIsMemberAttribute(): bool
    {
        return $this->member_id !== null;
    }
}

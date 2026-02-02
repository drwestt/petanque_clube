<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Participant individuel inscrit à une compétition en mode mêlée.
 * Les participants s'inscrivent seuls, puis les équipes sont formées automatiquement.
 */
class CompetitionParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_id',
        'member_id',
        'external_first_name',
        'external_last_name',
        'external_position',
        'external_rating',
        'external_gender',
        'has_paid',
        'amount_paid',
        'payment_method',
        'assigned_team_id',
    ];

    protected $casts = [
        'has_paid' => 'boolean',
        'amount_paid' => 'decimal:2',
        'external_rating' => 'integer',
    ];

    /**
     * Relations
     */
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function assignedTeam(): BelongsTo
    {
        return $this->belongsTo(CompetitionTeam::class, 'assigned_team_id');
    }

    /**
     * Accesseurs - Retourne les infos du membre si disponible, sinon les infos externes
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->member) {
            return $this->member->full_name;
        }

        return trim("{$this->external_first_name} {$this->external_last_name}");
    }

    public function getFirstNameAttribute(): string
    {
        return $this->member?->first_name ?? $this->external_first_name ?? '';
    }

    public function getLastNameAttribute(): string
    {
        return $this->member?->last_name ?? $this->external_last_name ?? '';
    }

    public function getPositionAttribute(): ?string
    {
        return $this->member?->position ?? $this->external_position;
    }

    public function getRatingAttribute(): int
    {
        return $this->member?->rating ?? $this->external_rating ?? 0;
    }

    public function getGenderAttribute(): ?string
    {
        return $this->member?->gender ?? $this->external_gender;
    }

    /**
     * Vérifie si c'est un participant externe (non membre du club)
     */
    public function isExternal(): bool
    {
        return $this->member_id === null;
    }

    /**
     * Vérifie si le participant est déjà assigné à une équipe
     */
    public function isAssigned(): bool
    {
        return $this->assigned_team_id !== null;
    }

    /**
     * Scopes
     */
    public function scopeUnassigned($query)
    {
        return $query->whereNull('assigned_team_id');
    }

    public function scopeAssigned($query)
    {
        return $query->whereNotNull('assigned_team_id');
    }

    public function scopePaid($query)
    {
        return $query->where('has_paid', true);
    }

    public function scopeUnpaid($query)
    {
        return $query->where('has_paid', false);
    }

    public function scopeMale($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('member', fn ($m) => $m->where('gender', 'male'))
                ->orWhere('external_gender', 'male');
        });
    }

    public function scopeFemale($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('member', fn ($m) => $m->where('gender', 'female'))
                ->orWhere('external_gender', 'female');
        });
    }
}

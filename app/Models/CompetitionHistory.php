<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'format',
        'date',
        'total_teams',
        'total_participants',
        'total_collected',
        'podium',
        'full_results',
        'pdf_path',
    ];

    protected $casts = [
        'date' => 'date',
        'total_collected' => 'decimal:2',
        'podium' => 'array',
        'full_results' => 'array',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Accessors
    public function getWinnerAttribute(): ?string
    {
        if (! $this->podium || empty($this->podium)) {
            return null;
        }

        $first = $this->podium[0] ?? null;

        return $first['team_name'] ?? null;
    }

    public function getSecondAttribute(): ?string
    {
        if (! $this->podium || count($this->podium) < 2) {
            return null;
        }

        $second = $this->podium[1] ?? null;

        return $second['team_name'] ?? null;
    }

    public function getThirdAttribute(): ?string
    {
        if (! $this->podium || count($this->podium) < 3) {
            return null;
        }

        $third = $this->podium[2] ?? null;

        return $third['team_name'] ?? null;
    }

    public function getTypeDisplayAttribute(): string
    {
        return match ($this->type) {
            'open' => __('sport.competition_type_open'),
            'members_only' => __('sport.competition_type_members'),
            default => $this->type,
        };
    }

    public function getFormatDisplayAttribute(): string
    {
        return match ($this->format) {
            'tete_a_tete' => __('sport.format_tete_a_tete'),
            'doublette_choisi' => __('sport.format_doublette_choisi'),
            'doublette_melee' => __('sport.format_doublette_melee'),
            'doublette_mixte_choisi' => __('sport.format_doublette_mixte_choisi'),
            'doublette_mixte_melee' => __('sport.format_doublette_mixte_melee'),
            'triplette_choisi' => __('sport.format_triplette_choisi'),
            'triplette_melee' => __('sport.format_triplette_melee'),
            'triplette_mixte_choisi' => __('sport.format_triplette_mixte_choisi'),
            'triplette_mixte_melee' => __('sport.format_triplette_mixte_melee'),
            default => $this->format,
        };
    }
}

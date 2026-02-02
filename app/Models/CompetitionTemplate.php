<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionTemplate extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'registration_fee' => 'decimal:2',
        'max_teams' => 'integer',
        'is_default' => 'boolean',
        'default_start_time' => 'datetime:H:i',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get format label
     */
    public function getFormatLabelAttribute(): string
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

    /**
     * Get type label
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'open' => __('sport.competition_type_open'),
            'members_only' => __('sport.competition_type_members'),
            default => $this->type,
        };
    }

    /**
     * Create a competition from this template
     */
    public function createCompetition(array $overrides = []): Competition
    {
        return Competition::create(array_merge([
            'user_id' => $this->user_id,
            'name' => $this->name,
            'type' => $this->type,
            'format' => $this->format,
            'registration_fee' => $this->registration_fee,
            'max_teams' => $this->max_teams,
            'description' => $this->description,
            'rules' => $this->rules,
            'location' => $this->location,
            'start_time' => $this->default_start_time,
            'status' => 'draft',
        ], $overrides));
    }
}

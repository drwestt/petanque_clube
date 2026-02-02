<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class BoardMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'member_id',
        'role',
        'password',
        'can_access_budget',
        'is_active',
        'last_login_at',
    ];

    protected $casts = [
        'can_access_budget' => 'boolean',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    // Accessors
    public function getDisplayNameAttribute(): string
    {
        return $this->member?->full_name ?? 'Membre inconnu';
    }

    public function getRoleDisplayAttribute(): string
    {
        return match ($this->role) {
            'president' => __('sport.role_president'),
            'treasurer' => __('sport.role_treasurer'),
            'secretary' => __('sport.role_secretary'),
            default => $this->role,
        };
    }

    // Méthodes
    public function setPasswordAttribute($value): void
    {
        // Ne hasher que si ce n'est pas déjà hashé
        if ($value && ! str_starts_with($value, '$2y$')) {
            $this->attributes['password'] = Hash::make($value);
        } else {
            $this->attributes['password'] = $value;
        }
    }

    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->password);
    }

    public function recordLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    // Rôles disponibles
    public static function roles(): array
    {
        return [
            'president' => __('sport.role_president'),
            'treasurer' => __('sport.role_treasurer'),
            'secretary' => __('sport.role_secretary'),
        ];
    }
}

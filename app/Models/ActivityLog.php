<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related model
     */
    public function model()
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }

    /**
     * Log a create activity
     */
    public static function logCreate(Model $model, ?string $description = null): self
    {
        return self::createLog('create', $model, $description ?? 'Created '.class_basename($model));
    }

    /**
     * Log an update activity
     */
    public static function logUpdate(Model $model, array $oldValues, ?string $description = null): self
    {
        return self::createLog('update', $model, $description ?? 'Updated '.class_basename($model), $oldValues);
    }

    /**
     * Log a delete activity
     */
    public static function logDelete(Model $model, ?string $description = null): self
    {
        return self::createLog('delete', $model, $description ?? 'Deleted '.class_basename($model));
    }

    /**
     * Create a log entry
     */
    protected static function createLog(string $type, Model $model, string $description, ?array $oldValues = null): self
    {
        return self::create([
            'user_id' => auth()->id() ?? $model->user_id ?? 1,
            'log_type' => $type,
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $type !== 'delete' ? $model->getAttributes() : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Get log type label
     */
    public function getLogTypeLabelAttribute(): string
    {
        return match ($this->log_type) {
            'create' => __('sport.log_create'),
            'update' => __('sport.log_update'),
            'delete' => __('sport.log_delete'),
            default => $this->log_type,
        };
    }

    /**
     * Get changed fields summary
     */
    public function getChangedFieldsAttribute(): array
    {
        if ($this->log_type !== 'update' || ! $this->old_values || ! $this->new_values) {
            return [];
        }

        $changes = [];
        foreach ($this->new_values as $key => $newValue) {
            $oldValue = $this->old_values[$key] ?? null;
            if ($oldValue !== $newValue && ! in_array($key, ['updated_at', 'created_at'])) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return $changes;
    }
}

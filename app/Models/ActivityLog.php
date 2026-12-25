<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip_address',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    /**
     * Get the user who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the subject model affected by this action.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Get a short display label for the subject model class.
     */
    public function subjectLabel(): string
    {
        if (! $this->subject_type) {
            return 'System';
        }

        return class_basename($this->subject_type).($this->subject_id ? " #{$this->subject_id}" : '');
    }

    /**
     * Get a badge color class suffix for this action category.
     */
    public function actionColor(): string
    {
        if (str_contains($this->action, 'deleted') || str_contains($this->action, 'rejected')) {
            return 'red';
        }

        if (str_contains($this->action, 'created') || str_contains($this->action, 'approved') || str_contains($this->action, 'imported') || str_contains($this->action, 'bulk')) {
            return 'emerald';
        }

        if (str_contains($this->action, 'toggled') || str_contains($this->action, 'activated')) {
            return 'amber';
        }

        return 'sky';
    }
}

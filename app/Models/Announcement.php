<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    public const TARGET_ROLES = [
        'all' => 'Everyone',
        'teacher' => 'Teachers Only',
        'student' => 'Students Only',
        'parent' => 'Parents Only',
    ];

    protected $fillable = [
        'author_id',
        'classroom_id',
        'title',
        'content',
        'target_role',
        'is_pinned',
        'event_date',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'event_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Scope announcements visible to the given user based on role and classroom.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $roleSlug = $user->role?->slug;

        $query->where(function (Builder $q) use ($roleSlug, $user): void {
            $q->where('target_role', 'all')
                ->orWhere('target_role', $roleSlug)
                ->orWhere('author_id', $user->id);
        });

        if ($user->isStudent()) {
            $query->where(function (Builder $q) use ($user): void {
                $q->whereNull('classroom_id');
                if ($user->classroom_id) {
                    $q->orWhere('classroom_id', $user->classroom_id);
                }
            });
        } elseif ($user->isParent()) {
            $childClassroomIds = $user->children()->whereNotNull('classroom_id')->pluck('classroom_id')->all();
            $query->where(function (Builder $q) use ($childClassroomIds): void {
                $q->whereNull('classroom_id');
                if (! empty($childClassroomIds)) {
                    $q->orWhereIn('classroom_id', $childClassroomIds);
                }
            });
        }

        return $query;
    }

    public function targetLabel(): string
    {
        return self::TARGET_ROLES[$this->target_role] ?? ucfirst($this->target_role);
    }
}

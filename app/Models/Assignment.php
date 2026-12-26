<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Assignment extends Model
{
    protected $fillable = [
        'classroom_id',
        'subject_id',
        'teacher_id',
        'title',
        'instructions',
        'attachment_path',
        'due_at',
        'max_score',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_score' => 'integer',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function isPastDue(): bool
    {
        return $this->due_at->isPast();
    }

    protected function attachmentUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->attachment_path) {
                return null;
            }

            return Storage::disk('public')->url($this->attachment_path);
        });
    }
}

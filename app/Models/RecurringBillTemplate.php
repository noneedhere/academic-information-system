<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RecurringBillTemplate extends Model
{
    protected $fillable = [
        'title_pattern',
        'description',
        'target_type',
        'classroom_id',
        'grade_level',
        'academic_year_id',
        'amount',
        'day_of_month',
        'due_days_after',
        'is_active',
        'last_generated_month',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'day_of_month' => 'integer',
            'due_days_after' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }

    /**
     * Render the monthly title pattern for a given date (replaces {month} and {year}).
     */
    public function renderTitle(?Carbon $date = null): string
    {
        $date ??= now();

        return str_replace(
            ['{month}', '{year}'],
            [$date->format('F'), $date->format('Y')],
            $this->title_pattern,
        );
    }

    public function targetSummary(): string
    {
        return match ($this->target_type) {
            'classroom' => 'Class: '.($this->classroom?->name ?? '—'),
            'grade_level' => 'Grade '.$this->grade_level,
            'academic_year' => 'AY '.($this->academicYear?->name ?? '—'),
            default => 'All Students',
        };
    }
}

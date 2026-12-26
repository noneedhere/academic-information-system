<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'student_id',
        'subject_id',
        'classroom_id',
        'academic_year_id',
        'teacher_id',
        'semester',
        'assignment_score',
        'midterm_score',
        'final_score',
        'final_grade',
        'letter_grade',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'assignment_score' => 'decimal:2',
            'midterm_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'final_grade' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Weighted final score: 30% Assignment + 30% Midterm + 40% Final Exam.
     */
    public static function computeFinalGrade(float $assignment, float $midterm, float $final): float
    {
        return round(($assignment * 0.30) + ($midterm * 0.30) + ($final * 0.40), 2);
    }

    /**
     * Convert numeric final score (0-100) to letter grade.
     */
    public static function computeLetterGrade(float $score): string
    {
        return match (true) {
            $score >= 85 => 'A',
            $score >= 75 => 'B',
            $score >= 65 => 'C',
            $score >= 55 => 'D',
            default => 'E',
        };
    }

    /**
     * Get badge color suffix for this letter grade.
     */
    public function letterColor(): string
    {
        return match ($this->letter_grade) {
            'A' => 'emerald',
            'B' => 'sky',
            'C' => 'amber',
            'D' => 'orange',
            default => 'red',
        };
    }
}

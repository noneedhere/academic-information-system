<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AssignmentActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Create a new digital assignment and notify enrolled students in the target classroom.
     *
     * @param  array{classroom_id: int|string, subject_id: int|string, title: string, instructions: string, due_at: string, max_score: int|string}  $data
     */
    public function createAssignment(User $teacher, array $data, ?UploadedFile $attachment = null): Assignment
    {
        $attachmentPath = $attachment?->store('assignment-attachments', 'public');

        $assignment = Assignment::create([
            'classroom_id' => (int) $data['classroom_id'],
            'subject_id' => (int) $data['subject_id'],
            'teacher_id' => $teacher->id,
            'title' => trim($data['title']),
            'instructions' => trim($data['instructions']),
            'attachment_path' => $attachmentPath,
            'due_at' => $data['due_at'],
            'max_score' => (int) $data['max_score'],
        ]);

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->where('classroom_id', $assignment->classroom_id)
            ->get();

        if ($students->isNotEmpty()) {
            Notification::send($students, new AssignmentActivityNotification($assignment, 'created'));
        }

        $this->auditLogService->record(
            'assignment.created',
            $assignment,
            "{$teacher->name} posted assignment '{$assignment->title}' (due {$assignment->due_at->format('d M Y H:i')}).",
            ['classroom_id' => $assignment->classroom_id, 'subject_id' => $assignment->subject_id],
            $teacher->id,
        );

        return $assignment;
    }

    /**
     * Submit or update a student's digital assignment submission.
     *
     * @throws ValidationException
     */
    public function submitAnswer(
        User $student,
        Assignment $assignment,
        ?string $answerText,
        ?UploadedFile $file = null,
    ): AssignmentSubmission {
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $cleanText = $answerText !== null && trim($answerText) !== '' ? trim($answerText) : null;

        if ($cleanText === null && $file === null && ! $existing?->file_path) {
            throw ValidationException::withMessages([
                'answer_text' => 'Please enter a text answer or upload a submission file.',
            ]);
        }

        $filePath = $existing?->file_path;
        if ($file) {
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $file->store('assignment-submissions', 'public');
        }

        $now = now();

        return AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'answer_text' => $cleanText,
                'file_path' => $filePath,
                'submitted_at' => $now,
                'is_late' => $now->gt($assignment->due_at),
            ]
        );
    }

    /**
     * Grade a student's assignment submission and notify the student.
     */
    public function gradeSubmission(
        AssignmentSubmission $submission,
        User $grader,
        float $score,
        ?string $feedback = null,
    ): AssignmentSubmission {
        $submission->update([
            'score' => round($score, 2),
            'feedback' => $feedback !== null && trim($feedback) !== '' ? trim($feedback) : null,
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ]);

        $submission->load(['assignment', 'student']);
        $submission->student?->notify(new AssignmentActivityNotification($submission->assignment, 'graded', $submission));

        $this->auditLogService->record(
            'assignment.graded',
            $submission,
            "{$grader->name} graded {$submission->student?->name}'s submission for '{$submission->assignment?->title}' ({$submission->score}/{$submission->assignment?->max_score}).",
            ['score' => (string) $submission->score],
            $grader->id,
        );

        return $submission;
    }

    /**
     * Compute normalized (0–100) average graded assignment scores per student for a classroom & subject.
     *
     * @return array<int, float> Map of student_id => average percentage score
     */
    public function getStudentAssignmentAverages(int $classroomId, int $subjectId): array
    {
        $submissions = AssignmentSubmission::with('assignment:id,max_score')
            ->whereNotNull('score')
            ->whereHas('assignment', function ($q) use ($classroomId, $subjectId): void {
                $q->where('classroom_id', $classroomId)
                    ->where('subject_id', $subjectId);
            })
            ->get();

        $averages = [];
        foreach ($submissions->groupBy('student_id') as $studentId => $items) {
            $normalizedScores = $items->map(function (AssignmentSubmission $s): float {
                $max = max(1, (int) ($s->assignment?->max_score ?? 100));

                return round(((float) $s->score / $max) * 100, 2);
            });

            $averages[(int) $studentId] = round((float) $normalizedScores->avg(), 2);
        }

        return $averages;
    }
}

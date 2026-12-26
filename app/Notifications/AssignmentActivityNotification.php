<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $eventType  One of: created, graded
     */
    public function __construct(
        private Assignment $assignment,
        private string $eventType,
        private ?AssignmentSubmission $submission = null,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'mail'];
        if (! empty(config('services.telegram.bot_token')) && ! empty($notifiable->telegram_chat_id)) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payload = $this->buildPayload();

        return (new MailMessage)
            ->subject("[SIAKAD] {$payload['title']}")
            ->greeting("Hello {$notifiable->name},")
            ->line($payload['message'])
            ->action('Open Assignment', $payload['action_url']);
    }

    public function toArray(object $notifiable): array
    {
        $payload = $this->buildPayload();

        return [
            'category' => 'assignment',
            'level' => $payload['level'],
            'title' => $payload['title'],
            'message' => $payload['message'],
            'action_url' => $payload['action_url'],
            'assignment_id' => $this->assignment->id,
        ];
    }

    /**
     * @return array{title: string, message: string, level: string, action_url: string}
     */
    private function buildPayload(): array
    {
        $this->assignment->loadMissing('subject');
        $subjectName = $this->assignment->subject?->name ?? 'Subject';
        $dueStr = $this->assignment->due_at->format('d M Y, H:i');
        $actionUrl = route('student.assignments.show', $this->assignment);

        if ($this->eventType === 'graded' && $this->submission) {
            return [
                'title' => "Assignment Graded: {$this->assignment->title}",
                'message' => "Your submission for {$subjectName} ('{$this->assignment->title}') received a score of {$this->submission->score} / {$this->assignment->max_score}."
                    .($this->submission->feedback ? " Feedback: {$this->submission->feedback}" : ''),
                'level' => 'emerald',
                'action_url' => $actionUrl,
            ];
        }

        return [
            'title' => "New Assignment: {$this->assignment->title}",
            'message' => "A new {$subjectName} assignment ('{$this->assignment->title}') has been posted. Due: {$dueStr}.",
            'level' => 'sky',
            'action_url' => $actionUrl,
        ];
    }
}

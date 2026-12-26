<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $eventType  One of: submitted, approved, rejected
     */
    public function __construct(
        private LeaveRequest $leaveRequest,
        private string $eventType,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database', 'mail'];
        if (! empty(config('services.telegram.bot_token')) && ! empty($notifiable->telegram_chat_id)) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $payload = $this->buildPayload($notifiable);

        return (new MailMessage)
            ->subject("[SIAKAD] {$payload['title']}")
            ->greeting("Hello {$notifiable->name},")
            ->line($payload['message'])
            ->action('Open Leave Requests', $payload['action_url']);
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payload = $this->buildPayload($notifiable);

        return [
            'category' => 'leave_request',
            'level' => $payload['level'],
            'title' => $payload['title'],
            'message' => $payload['message'],
            'action_url' => $payload['action_url'],
            'leave_request_id' => $this->leaveRequest->id,
        ];
    }

    /**
     * Build consistent notification copy and destination URL.
     *
     * @return array{title: string, message: string, level: string, action_url: string}
     */
    private function buildPayload(object $notifiable): array
    {
        $this->leaveRequest->loadMissing('student');
        $date = $this->leaveRequest->date->format('d M Y');
        $typeLabel = $this->leaveRequest->type->label();
        $studentName = $this->leaveRequest->student?->name ?? 'Student';

        $isReviewer = method_exists($notifiable, 'isStudent') && ! $notifiable->isStudent();
        $actionUrl = $isReviewer
            ? route('leave-requests.index')
            : route('student.leave-requests.index');

        return match ($this->eventType) {
            'submitted' => [
                'title' => "New {$typeLabel} Request from {$studentName}",
                'message' => "{$studentName} submitted a {$typeLabel} leave request for {$date}: \"{$this->leaveRequest->reason}\".",
                'level' => 'sky',
                'action_url' => $actionUrl,
            ],
            'approved' => [
                'title' => "Leave Request Approved ({$date})",
                'message' => "Your {$typeLabel} request for {$date} has been approved and synced to your attendance record."
                    .($this->leaveRequest->review_notes ? " Notes: {$this->leaveRequest->review_notes}" : ''),
                'level' => 'emerald',
                'action_url' => $actionUrl,
            ],
            default => [
                'title' => "Leave Request Rejected ({$date})",
                'message' => "Your {$typeLabel} request for {$date} was rejected."
                    .($this->leaveRequest->review_notes ? " Reason: {$this->leaveRequest->review_notes}" : ''),
                'level' => 'red',
                'action_url' => $actionUrl,
            ],
        };
    }
}

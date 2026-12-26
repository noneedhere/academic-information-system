<?php

namespace App\Notifications;

use App\Models\Attendance;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private Attendance $attendance,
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
        $statusLabel = $this->attendance->status->label();
        $dateFormatted = $this->attendance->date->format('d M Y');

        $mail = (new MailMessage)
            ->subject("[SIAKAD] Attendance Alert: {$statusLabel} ({$dateFormatted})")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your attendance on {$dateFormatted} has been recorded as **{$statusLabel}**.");

        if ($this->attendance->notes) {
            $mail->line("Notes: {$this->attendance->notes}");
        }

        return $mail->action('View My Attendance', route('student.attendance.index'));
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusLabel = $this->attendance->status->label();
        $dateFormatted = $this->attendance->date->format('d M Y');

        return [
            'category' => 'attendance',
            'level' => $this->attendance->status->color(),
            'title' => "Attendance Marked: {$statusLabel}",
            'message' => "Your attendance on {$dateFormatted} was recorded as {$statusLabel}"
                .($this->attendance->notes ? " ({$this->attendance->notes})." : '.'),
            'action_url' => route('student.attendance.index'),
            'attendance_id' => $this->attendance->id,
        ];
    }
}

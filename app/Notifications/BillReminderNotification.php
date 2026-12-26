<?php

namespace App\Notifications;

use App\Models\Bill;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BillReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $eventType  One of: created, due_soon, overdue
     */
    public function __construct(
        private Bill $bill,
        private string $eventType = 'created',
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
        $payload = $this->buildMessagePayload();

        return (new MailMessage)
            ->subject("[SIAKAD] {$payload['title']}")
            ->greeting("Hello {$notifiable->name},")
            ->line($payload['message'])
            ->line("Amount: {$this->bill->formattedAmount()}")
            ->line("Due Date: {$this->bill->due_date->format('d M Y')}")
            ->action('View My Bills', route('bills.index'));
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payload = $this->buildMessagePayload();

        return [
            'category' => 'billing',
            'level' => $payload['level'],
            'title' => $payload['title'],
            'message' => $payload['message'],
            'action_url' => route('bills.index'),
            'bill_id' => $this->bill->id,
            'event_type' => $this->eventType,
        ];
    }

    /**
     * Build consistent title, message, and badge level across channels.
     *
     * @return array{title: string, message: string, level: string}
     */
    private function buildMessagePayload(): array
    {
        $dueDate = $this->bill->due_date->format('d M Y');
        $amount = $this->bill->formattedAmount();

        return match ($this->eventType) {
            'overdue' => [
                'title' => "Overdue Bill: {$this->bill->title}",
                'message' => "Your bill '{$this->bill->title}' ({$amount}) was due on {$dueDate} and is now overdue.",
                'level' => 'red',
            ],
            'due_soon' => [
                'title' => "Upcoming Bill Due: {$this->bill->title}",
                'message' => "Reminder: '{$this->bill->title}' ({$amount}) is due on {$dueDate}.",
                'level' => 'amber',
            ],
            default => [
                'title' => "New Bill Assigned: {$this->bill->title}",
                'message' => "A new bill '{$this->bill->title}' ({$amount}) has been issued with due date {$dueDate}.",
                'level' => 'sky',
            ],
        };
    }
}

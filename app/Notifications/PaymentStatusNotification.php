<?php

namespace App\Notifications;

use App\Models\BillPayment;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $eventType  One of: submitted, verified, rejected
     */
    public function __construct(
        private BillPayment $payment,
        private string $eventType,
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
        $payload = $this->buildPayload($notifiable);

        return (new MailMessage)
            ->subject("[SIAKAD] {$payload['title']}")
            ->greeting("Hello {$notifiable->name},")
            ->line($payload['message'])
            ->action('View Details', $payload['action_url']);
    }

    public function toArray(object $notifiable): array
    {
        $payload = $this->buildPayload($notifiable);

        return [
            'category' => 'payment',
            'level' => $payload['level'],
            'title' => $payload['title'],
            'message' => $payload['message'],
            'action_url' => $payload['action_url'],
            'payment_id' => $this->payment->id,
            'bill_id' => $this->payment->bill_id,
        ];
    }

    /**
     * @return array{title: string, message: string, level: string, action_url: string}
     */
    private function buildPayload(object $notifiable): array
    {
        $this->payment->loadMissing(['bill', 'student']);
        $billTitle = $this->payment->bill?->title ?? 'Bill';
        $amount = $this->payment->formattedAmount();
        $studentName = $this->payment->student?->name ?? 'Student';

        $isAdmin = method_exists($notifiable, 'isAdmin') && $notifiable->isAdmin();
        $actionUrl = $isAdmin ? route('admin.payments.index') : route('bills.index');

        return match ($this->eventType) {
            'submitted' => [
                'title' => "Payment Proof Uploaded: {$billTitle}",
                'message' => "{$studentName} uploaded a {$this->payment->methodLabel()} proof ({$amount}, Ref: {$this->payment->reference_code}) awaiting verification.",
                'level' => 'amber',
                'action_url' => $actionUrl,
            ],
            'verified' => [
                'title' => "Payment Verified: {$billTitle}",
                'message' => "Payment of {$amount} for '{$billTitle}' has been confirmed. Official receipt {$this->payment->bill?->receipt_number} is now ready to download.",
                'level' => 'emerald',
                'action_url' => $actionUrl,
            ],
            default => [
                'title' => "Payment Rejected: {$billTitle}",
                'message' => "Your payment proof for '{$billTitle}' ({$amount}) was rejected."
                    .($this->payment->admin_notes ? " Reason: {$this->payment->admin_notes}" : ''),
                'level' => 'red',
                'action_url' => $actionUrl,
            ],
        };
    }
}

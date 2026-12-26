<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramChannel
{
    /**
     * Send a free Telegram Bot API message if both bot token and user chat ID are configured.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        $botToken = config('services.telegram.bot_token');
        $chatId = $notifiable->telegram_chat_id ?? null;

        if (empty($botToken) || empty($chatId)) {
            return;
        }

        $text = method_exists($notification, 'toTelegram')
            ? $notification->toTelegram($notifiable)
            : $this->fallbackText($notifiable, $notification);

        if (empty($text)) {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (Throwable $e) {
            Log::warning('Telegram notification delivery failed', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function fallbackText(object $notifiable, Notification $notification): string
    {
        if (! method_exists($notification, 'toArray')) {
            return '';
        }

        $data = $notification->toArray($notifiable);
        $title = e($data['title'] ?? 'SIAKAD Notification');
        $message = e($data['message'] ?? '');

        return "<b>[SIAKAD] {$title}</b>\n{$message}";
    }
}

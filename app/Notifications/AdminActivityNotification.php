<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AdminActivityNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $actor,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, url: string, actor: string, time: string}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'actor' => $this->actor,
            'time' => now()->format('H:i d/m'),
        ];
    }
}

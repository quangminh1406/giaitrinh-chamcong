<?php

namespace App\Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShiftEventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $eventType,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $url = null,
        public readonly array $meta = []
    ) {
    }

    /**
     * Chi gui qua dung cac kenh user da bat trong cai dat ca nhan.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];

        if (!empty($notifiable->notify_inapp)) {
            $channels[] = 'database';
        }

        // Neu user bat email va KHONG bat che do gui gop (digest) -> gui email ngay qua queue
        if (!empty($notifiable->notify_email) && empty($notifiable->notify_email_digest)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())
            ->subject('[' . config('app.name', 'Giải trình Ca') . '] ' . $this->title)
            ->greeting('Xin chào ' . ($notifiable->name ?? 'bạn') . ',')
            ->line($this->body);

        if ($this->url) {
            $mail->action('Xem chi tiết trên hệ thống', $this->url);
        }

        return $mail->salutation('Trân trọng, Hệ thống Quản lý & Giải trình Ca làm việc');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'meta' => $this->meta,
        ];
    }
}

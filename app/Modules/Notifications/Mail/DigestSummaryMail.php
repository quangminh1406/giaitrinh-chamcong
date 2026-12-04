<?php

namespace App\Modules\Notifications\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class DigestSummaryMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param Collection<int, \App\Models\NotificationDigest> $items
     */
    public function __construct(
        public readonly User $user,
        public readonly Collection $items
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[' . config('app.name', 'Giải trình Ca') . '] Tổng hợp ' . $this->items->count() . ' thông báo mới'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.digest'
        );
    }
}

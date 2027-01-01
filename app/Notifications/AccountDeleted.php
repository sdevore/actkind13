<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountDeleted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $keptPosts) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your account has been deleted')
            ->line('Your ActKind.online account has been deleted, as you asked.')
            ->line($this->keptPosts
                ? 'Your acts, comments and appreciations remain, without your name on them.'
                : 'Your acts, comments and appreciations have been deleted with it.');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an author that a moderator hid their act or comment. It carries only plain text, so it says nothing
 * about who reported the item and can still be sent if the item has since been removed.
 */
class ContentHidden extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  'act'|'comment'  $kind
     * @param  string|null  $url  null when the author has no page to see the item on
     */
    public function __construct(
        public string $kind,
        public string $excerpt,
        public string $reason,
        public ?string $url = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Your {$this->kind} has been hidden")
            ->line("A moderator has hidden your {$this->kind} \"{$this->excerpt}\". Other members can no longer see it.")
            ->line("Reason: {$this->reason}");

        if ($this->url !== null) {
            $mail->action("View your {$this->kind}", $this->url);
        }

        return $mail->line('If you think this is a mistake, email '.config('moderation.appeal_email').'.');
    }
}

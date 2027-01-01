<?php

namespace App\Notifications;

use App\Filament\Resources\Flags\FlagResource;
use App\Models\Comment;
use App\Models\Flag;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells moderators that an item needs review. It names neither the reporter nor the author, and quotes
 * nothing, because mailboxes are less private than the admin panel.
 */
class ReportReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Flag $flag) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $item = $this->flag->flaggable_type === (new Comment)->getMorphClass() ? 'comment' : 'act';

        return (new MailMessage)
            ->subject("New report: {$item}")
            ->line("A member reported a {$item}.")
            ->line("Reason: {$this->flag->category->getLabel()}")
            ->action('Review the report', FlagResource::getUrl('view', ['record' => $this->flag], panel: 'admin'));
    }
}

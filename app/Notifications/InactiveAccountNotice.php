<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Notifications\Concerns\EscapesMarkdown;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Asks an organisation that has not logged in for long whether it still needs
 * its account - logging in keeps it.
 */
class InactiveAccountNotice extends Notification
{
    use EscapesMarkdown;

    public function __construct(private readonly CarbonInterface $deleteAfter) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(Organization $notifiable): MailMessage
    {
        $replace = ['name' => $notifiable->name, 'portal' => config('app.name')];

        return (new MailMessage)
            ->subject(__('mail.inactive_subject', $replace))
            ->line($notifiable->last_login_at !== null
                ? __('mail.inactive_last_login', [...$replace, 'name' => $this->escape($notifiable->name), 'date' => $notifiable->last_login_at->isoFormat('L')])
                : __('mail.inactive_never_logged_in', [...$replace, 'name' => $this->escape($notifiable->name)]))
            ->line(__('mail.inactive_deadline', ['date' => $this->deleteAfter->isoFormat('L')]))
            ->action(__('mail.inactive_action'), route('login'))
            ->line(__('mail.inactive_nothing_to_do'));
    }
}

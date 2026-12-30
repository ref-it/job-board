<?php

namespace App\Notifications;

use App\Models\NewsletterSubscription;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The link to confirm a new newsletter subscription (double opt-in)
 */
class NewsletterConfirmation extends Notification
{
    public function __construct(public NewsletterSubscription $subscription) {}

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
            ->subject(__('mail.newsletter_confirm_subject', ['portal' => config('app.name')]))
            ->line(__('mail.newsletter_confirm_intro', ['portal' => config('app.name')]))
            ->action(__('mail.newsletter_confirm_action'), route('newsletter.confirm', $this->subscription->token))
            ->line(__('mail.newsletter_confirm_expiry', ['days' => NewsletterSubscription::CONFIRMATION_DAYS]));
    }
}

<?php

namespace App\Notifications;

use App\Models\NewsletterSubscription;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an address already subscribed is entered again: the link to its
 * settings - the form itself changes nothing, as anybody could fill it in.
 */
class NewsletterSettingsLink extends Notification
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
            ->subject(__('mail.newsletter_settings_subject', ['portal' => config('app.name')]))
            ->line(__('mail.newsletter_settings_intro', ['portal' => config('app.name')]))
            ->action(__('mail.newsletter_settings_action'), route('newsletter.settings', $this->subscription->token))
            ->line(__('mail.newsletter_settings_ignore'));
    }
}

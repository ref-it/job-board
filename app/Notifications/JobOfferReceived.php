<?php

namespace App\Notifications;

use App\Models\JobOffer;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Thanks the organisation for a submitted job offer and leads to the page
 * showing its status, where it can be edited too.
 */
class JobOfferReceived extends Notification
{
    public function __construct(public JobOffer $jobOffer) {}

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
            ->subject(__('mail.received_subject', ['title' => $this->jobOffer->title]))
            ->line(__('mail.received_thanks'))
            ->action(__('mail.received_action'), route('jobs.edit', $this->jobOffer))
            ->line(__('mail.received_approval'));
    }
}

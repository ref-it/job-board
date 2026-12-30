<?php

namespace App\Notifications;

use App\Models\JobOffer;
use App\Notifications\Concerns\EscapesMarkdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Announces a newly submitted job offer to the job portal representatives
 * (JOB_OFFER_NOTIFICATION_EMAIL), so they can review and approve it.
 */
class JobOfferSubmitted extends Notification
{
    use EscapesMarkdown;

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
        $jobOffer = $this->jobOffer;

        return (new MailMessage)
            ->subject(__('mail.submitted_subject', ['title' => $jobOffer->title]))
            ->line(__('mail.submitted_intro'))
            ->line(__('mail.submitted_details', [
                'title' => $this->escape($jobOffer->title),
                'company' => $this->escape($jobOffer->organization?->name),
                'contact' => $this->escape($jobOffer->contact_person.' <'.$jobOffer->contact_email.'>'),
                'from' => $jobOffer->published_from->isoFormat('L'),
                'until' => $jobOffer->published_until->isoFormat('L'),
            ]))
            ->action(__('mail.submitted_action'), route('admin.jobs'))
            ->line(__('mail.submitted_preview', ['url' => route('jobs.show', $jobOffer)]));
    }
}

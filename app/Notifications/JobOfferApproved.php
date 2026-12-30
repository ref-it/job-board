<?php

namespace App\Notifications;

use App\Models\JobOffer;
use App\Notifications\Concerns\EscapesMarkdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobOfferApproved extends Notification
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
        $from = $this->jobOffer->published_from->isFuture() ? $this->jobOffer->published_from : today();

        return (new MailMessage)
            ->subject(__('mail.approved_subject', ['title' => $this->jobOffer->title]))
            ->line(__('mail.approved_intro', ['title' => $this->escape($this->jobOffer->title)]))
            ->line(__('mail.approved_period', [
                'from' => $from->isoFormat('L'),
                'until' => $this->jobOffer->published_until->isoFormat('L'),
            ]))
            ->action(__('mail.approved_action'), route('jobs.show', $this->jobOffer))
            ->line(__('mail.approved_changes'))
            ->when(is_string($contact = config('jobs.notification_email')) && $contact !== '', fn (MailMessage $mail) => $mail
                ->line(__('messages.edit_locked_contact').' '.$contact.'.'));
    }
}

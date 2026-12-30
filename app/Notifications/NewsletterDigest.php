<?php

namespace App\Notifications;

use App\Models\JobOffer;
use App\Models\NewsletterSubscription;
use App\Notifications\Concerns\EscapesMarkdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Symfony\Component\Mime\Email;

/**
 * The newsletter: the new offers matching the choice of the subscriber, with
 * the links to the settings and to unsubscribe - also as List-Unsubscribe
 * header, so mail programs offer unsubscribing with one click (RFC 8058).
 */
class NewsletterDigest extends Notification
{
    use EscapesMarkdown;

    /**
     * @param  Collection<int, JobOffer>  $jobOffers
     */
    public function __construct(public NewsletterSubscription $subscription, public Collection $jobOffers) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $unsubscribe = route('newsletter.unsubscribe', $this->subscription->token);

        $mail = (new MailMessage)
            ->subject(trans_choice('mail.newsletter_digest_subject', $this->jobOffers->count(), ['count' => $this->jobOffers->count(), 'portal' => config('app.name')]))
            ->line(trans_choice('mail.newsletter_digest_intro', $this->jobOffers->count(), ['count' => $this->jobOffers->count()]));

        foreach ($this->jobOffers as $jobOffer) {
            $details = collect([$jobOffer->organization?->name, $jobOffer->place, $jobOffer->remote ? __('messages.job_remote') : null])->filter()->implode(' · ');
            $mail->line('**['.$this->escape($jobOffer->title).']('.route('jobs.show', $jobOffer).')**'.($details !== '' ? '  '.PHP_EOL.$this->escape($details) : ''));
        }

        return $mail
            ->action(__('mail.newsletter_digest_action'), route('start'))
            ->line(__('mail.newsletter_digest_settings', ['url' => route('newsletter.settings', $this->subscription->token)]))
            ->line(__('mail.newsletter_digest_unsubscribe', ['url' => $unsubscribe]))
            ->withSymfonyMessage(function (Email $message) use ($unsubscribe): void {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribe.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}

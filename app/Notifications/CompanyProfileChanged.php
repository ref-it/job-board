<?php

namespace App\Notifications;

use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\Concerns\EscapesMarkdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the job portal representatives (JOB_OFFER_NOTIFICATION_EMAIL) that an
 * organisation changed its company data: it is shown at the offers already
 * approved right away, without another approval.
 */
class CompanyProfileChanged extends Notification
{
    use EscapesMarkdown;

    /**
     * @param  list<string>  $fields  the changed ones of Organization::PUBLIC_FIELDS
     */
    public function __construct(public Organization $organization, public JobOffer $jobOffer, public array $fields) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $fields = array_map(fn (string $field): string => __($field === 'logo' ? 'messages.logo' : 'messages.company_'.$field), $this->fields);

        return (new MailMessage)
            ->subject(__('mail.company_changed_subject', ['company' => $this->organization->name]))
            ->line(__('mail.company_changed_intro', ['company' => $this->escape($this->organization->name)]))
            ->line(__('mail.company_changed_fields', ['fields' => implode(', ', $fields)]))
            ->action(__('mail.company_changed_action'), route('jobs.show', $this->jobOffer))
            ->line(__('mail.company_changed_block', ['url' => route('admin.organizations')]));
    }
}

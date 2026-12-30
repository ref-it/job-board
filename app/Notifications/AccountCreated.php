<?php

namespace App\Notifications;

use App\Models\JobOffer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent when a job offer was submitted without an account: thanks for the
 * offer and sets the password of the account created for it. The link
 * confirms the email address too, see NewPasswordController.
 */
class AccountCreated extends ResetPassword
{
    public function __construct(#[\SensitiveParameter] $token, public JobOffer $jobOffer)
    {
        parent::__construct($token);
    }

    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('mail.received_subject', ['title' => $this->jobOffer->title]))
            ->line(__('mail.received_thanks'))
            ->line(__('messages.account_created_intro', ['app' => config('app.name')]))
            ->action(__('messages.account_created_action'), $url)
            ->line(__('mail.received_after_password', ['url' => route('jobs.edit', $this->jobOffer)]))
            ->line(__('messages.account_created_expiry', [
                'count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]))
            ->line(__('messages.account_created_ignore'));
    }
}

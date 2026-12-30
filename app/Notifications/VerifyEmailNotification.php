<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('mail.verify_subject'))
            ->line(__('mail.verify_intro'))
            ->action(__('mail.verify_action'), $url)
            ->line(__('mail.verify_ignore'));
    }
}

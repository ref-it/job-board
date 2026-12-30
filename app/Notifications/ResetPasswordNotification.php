<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('mail.reset_subject'))
            ->line(__('mail.reset_intro'))
            ->action(__('mail.reset_action'), $url)
            ->line(__('mail.reset_expiry', ['count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire')]))
            ->line(__('mail.reset_ignore'));
    }
}

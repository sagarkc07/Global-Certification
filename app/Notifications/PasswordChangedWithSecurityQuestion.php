<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the account owner their password was changed by answering the security question,
 * so a change they didn't make is noticed straight away.
 */
class PasswordChangedWithSecurityQuestion extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $ipAddress,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your password was changed'))
            ->line(__('The password for your account was just changed by answering your security question.'))
            ->line(__('Time: :time. Network address: :ip.', [
                'time' => now(config('site.timezone'))->format('j M Y, g:i a'),
                'ip' => $this->ipAddress,
            ]))
            ->line(__('If this was not you, reset your password straight away and change your security question.'))
            ->action(__('Reset password'), route('password.request'));
    }
}

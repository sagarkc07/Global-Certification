<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewSubmissionReceived extends Notification
{
    use Queueable;

    /**
     * @param  array<string, string|int|null>  $fields  Label => value pairs shown in the email.
     */
    public function __construct(
        public readonly string $title,
        public readonly string $reference,
        public readonly array $fields,
        public readonly ?string $replyToEmail = null,
        public readonly ?string $replyToName = null,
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
        $mail = (new MailMessage)
            ->subject("[Website] {$this->title} {$this->reference}")
            ->greeting($this->title)
            ->line(__('A new submission was received on the website. Reference: **:reference**', ['reference' => $this->reference]));

        foreach ($this->fields as $label => $value) {
            if (filled($value)) {
                $mail->line("**{$label}:** ".self::plainText((string) $value));
            }
        }

        if ($this->replyToEmail) {
            $mail->replyTo($this->replyToEmail, $this->replyToName);
        }

        return $mail->salutation(__('Reply to this email to respond to the customer directly.'));
    }

    /**
     * Visitor text on one line, with Markdown characters escaped so it can't turn into
     * links or images (e.g. a disguised phishing link) in the email staff receive.
     */
    private static function plainText(string $value): string
    {
        return preg_replace('/([\\\\`*_\[\]()!#|~{}])/', '\\\\$1', str_replace(["\r\n", "\r", "\n"], ' ', $value)) ?? '';
    }
}

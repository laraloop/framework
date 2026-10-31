<?php

declare(strict_types=1);

namespace Laraloop\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** @internal Per-request notification; host ResetPassword callbacks remain untouched. */
final class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $url, public readonly int $expires, string $locale)
    {
        $this->locale($locale);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('laraloop::messages.auth_mail_subject'))
            ->greeting(__('laraloop::messages.auth_mail_greeting'))
            ->line(__('laraloop::messages.auth_mail_intro'))
            ->action(__('laraloop::messages.auth_mail_action'), $this->url)
            ->line(__('laraloop::messages.auth_mail_expiry', ['minutes' => $this->expires]))
            ->line(__('laraloop::messages.auth_mail_ignore'))
            ->salutation(__('laraloop::messages.auth_mail_salutation', ['name' => config('app.name')]));
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AccountActivationNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $token = Str::random(32);
        Cache::put(
            'account_activation:'.hash('sha256', $token),
            $notifiable->getKey(),
            now()->addMinutes((int) config('auth.verification.expire', 60))
        );
        $url = route('account.activate', ['token' => $token]);

        return (new MailMessage)
            ->from(config('mail.from.address'), 'هماره‌یار')
            ->subject('فعال‌سازی حساب هماره‌یار')
            ->view('emails.account-activation', [
                'activationUrl' => $url,
                'recipientName' => $notifiable->name ?? 'همکار عزیز',
            ])
            ->text('emails.account-activation-text', [
                'activationUrl' => $url,
                'recipientName' => $notifiable->name ?? 'همکار عزیز',
            ]);
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AccountActivationNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]
        );

        return (new MailMessage)
            ->subject('فعال‌سازی حساب هماره‌یار')
            ->greeting('سلام '.($notifiable->name ?? 'همکار عزیز').'،')
            ->line('برای فعال‌سازی حساب کاربری خود در هماره‌یار، روی دکمه زیر بزنید.')
            ->action('فعال‌سازی حساب', $url)
            ->line('این لینک به‌مدت محدود معتبر است. اگر این حساب را ایجاد نکرده‌اید، این پیام را نادیده بگیرید.')
            ->salutation('با احترام، تیم هماره‌یار');
    }
}

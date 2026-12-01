<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUserNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $loginEmail, private readonly string $temporaryPassword)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('به هماره‌یار خوش آمدید')
            ->greeting('سلام '.($notifiable->name ?? 'همکار عزیز').'،')
            ->line('حساب کاربری شما در سامانه هماره‌یار ایجاد شده است.')
            ->line('برای فعال‌سازی حساب، ایمیل فعال‌سازی را تأیید کنید.')
            ->line('رمز عبور موقت شما: '.$this->temporaryPassword)
            ->line('پس از ورود نخست، سامانه شما را ملزم می‌کند رمز شخصی خود را تعیین کنید. این رمز موقت را پس از ورود تغییر دهید.')
            ->action('ورود به هماره‌یار', route('login'))
            ->line('نام کاربری شما: '.$this->loginEmail)
            ->salutation('با احترام، تیم هماره‌یار');
    }
}

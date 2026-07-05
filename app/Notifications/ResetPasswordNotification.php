<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

class ResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public string $token;
    public ?string $appName;

    public function __construct(string $token, ?string $appName = null)
    {
        $this->token = $token;
        $this->appName = $appName ?? config('app.name', 'MannaPOS');
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $minutes = config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('[' . $this->appName . '] ' . Lang::get('Reset Your Password'))
            ->view('emails.password-reset', [
                'resetUrl' => $resetUrl,
                'userName' => $notifiable->name ?? $notifiable->email,
                'appName'  => $this->appName,
                'minutes'  => $minutes,
                'email'    => $notifiable->email,
            ]);
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RestablecerContrasenaNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    /**
     * Canales por los que se enviará la notificación.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Construye el correo de recuperación en español.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $minutos = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('Restablecer contraseña - SIGIP')
            ->greeting('Hola, ' . ($notifiable->nombre ?? ''))
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta de SIGIP.')
            ->action('Restablecer contraseña', $url)
            ->line("Este enlace será válido durante {$minutos} minutos.")
            ->line('Si no solicitaste este cambio, puedes ignorar este correo. Tu contraseña seguirá siendo la misma.')
            ->salutation('Saludos, equipo SIGIP - Spacio Muebles');
    }
}

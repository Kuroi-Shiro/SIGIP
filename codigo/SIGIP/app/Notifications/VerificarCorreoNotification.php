<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerificarCorreoNotification extends VerifyEmail
{
    /**
     * Construye el correo de verificación en español.
     * $url es el enlace firmado y con expiración generado por Laravel.
     */
    protected function buildMailMessage($url): MailMessage
    {
        $minutos = (int) config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject('Verifica tu correo - SIGIP')
            ->greeting('Hola')
            ->line('Confirma tu dirección de correo electrónico para activar tu acceso a SIGIP.')
            ->action('Verificar correo', $url)
            ->line("Este enlace será válido durante {$minutos} minutos.")
            ->line('Si no esperabas este correo, puedes ignorarlo.')
            ->salutation('Saludos, equipo SIGIP - Spacio Muebles');
    }
}

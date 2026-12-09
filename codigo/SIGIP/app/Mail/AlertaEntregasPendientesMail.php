<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertaEntregasPendientesMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Collection $entregas
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SIGIP - Alerta de entregas pendientes por 30 días o más',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.entregas-pendientes',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

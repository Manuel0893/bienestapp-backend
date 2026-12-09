<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo con el código de un solo uso para entrar, registrarse o eliminar la cuenta desde la app.
 *
 * Va por la cola (así la API responde igual de rápido exista o no la cuenta) y cifrado con `ShouldBeEncrypted`:
 * el código no queda en claro en la tabla `jobs` mientras espera al worker.
 */
class CodigoAccesoMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $codigo,
        public int $minutos,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de acceso · '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.codigo-acceso');
    }
}

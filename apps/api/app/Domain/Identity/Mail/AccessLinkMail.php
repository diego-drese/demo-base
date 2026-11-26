<?php

declare(strict_types=1);

namespace App\Domain\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Link de acesso (primeiro acesso, esqueci a senha ou entrar sem senha), de uso único. Sempre pela fila (base: seadv2). */
final class AccessLinkMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $name,
        public readonly string $url,
        public readonly string $productName,
        public readonly bool $firstAccess,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->firstAccess ? 'Seu primeiro acesso ao ' : 'Seu link de acesso ao ').$this->productName);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.access-link');
    }
}

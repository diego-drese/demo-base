<?php

declare(strict_types=1);

namespace App\Domain\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Para os administradores: alguém disse "Não fui eu" para um acesso, que já foi encerrado. */
final class SessionReportedMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $account,
        public readonly string $device,
        public readonly ?string $ip,
        public readonly string $productName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Acesso não reconhecido no '.$this->productName);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.session-reported');
    }
}

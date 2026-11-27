<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * O e-mail de uma notificação (ADR-029). Não vai para a fila: quem manda já é o worker das notificações
 * (DispatchDeliveries), que roda pela fila ou pelo agendador. É a única exceção do MailIsQueuedTest.
 */
final class NotificationMail extends Mailable
{
    public function __construct(
        public readonly string $heading,
        public readonly ?string $text,
        public readonly ?string $url,
        public readonly string $actionLabel,
        public readonly string $productName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading.' · '.$this->productName);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.notification');
    }
}

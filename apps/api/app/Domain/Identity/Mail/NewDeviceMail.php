<?php

declare(strict_types=1);

namespace App\Domain\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso de entrada por um aparelho novo, com o botão "Não fui eu" (base: seadv2). */
final class NewDeviceMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $name,
        public readonly string $device,
        public readonly ?string $ip,
        public readonly string $when,
        public readonly string $notMeUrl,
        public readonly string $productName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Novo acesso à sua conta no '.$this->productName);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.new-device');
    }
}

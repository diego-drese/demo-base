<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Ports;

/**
 * Mandar uma notificação (ADR-029), de qualquer módulo:
 *
 *   app(Notifier::class)->notify('security.new_device', [$user], 'Um aparelho novo entrou', 'Chrome no macOS...', url: '/perfil');
 *
 * O tipo precisa estar em config/notifications.php. Aparece no sino na hora; e-mail e push seguem as preferências da
 * pessoa e o horário comercial (o que é crítico sai na hora).
 */
interface Notifier
{
    /**
     * @param  iterable<Recipient>  $recipients
     * @param  array<string, mixed>  $data  extras (ex.: action_label, o texto do botão no e-mail)
     */
    public function notify(string $type, iterable $recipients, string $title, ?string $body = null, ?string $url = null, array $data = []): int;
}

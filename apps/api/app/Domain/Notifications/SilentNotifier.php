<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Notifications\Ports\Notifier;

/**
 * O Notifier com o módulo Notifications desligado em Plataforma → Módulos (ADR-037): ninguém é avisado (nem sino, nem
 * e-mail, nem push) e quem chama segue sem saber. Os outros módulos não precisam conferir nada.
 */
final class SilentNotifier implements Notifier
{
    public function notify(string $type, iterable $recipients, string $title, ?string $body = null, ?string $url = null, array $data = [], ?array $channels = null): int
    {
        return 0;
    }

    public function channels(): array
    {
        return [];
    }
}

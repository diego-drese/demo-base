<?php

declare(strict_types=1);

namespace App\Domain\System;

use App\Domain\Identity\Ports\People;
use App\Domain\Notifications\Ports\Notifier;
use Illuminate\Support\Facades\Cache;

/**
 * Alertas da plataforma para os super administradores (ADR-029, rodada 07): backup falhou, fila parou, tarefa falhou.
 * O mesmo alerta não se repete dentro do intervalo (`$every`), para não virar enxurrada.
 */
final class PlatformAlerts
{
    public function __construct(private readonly Notifier $notifier, private readonly People $people) {}

    public function send(string $type, string $title, string $body, string $key, int $everyMinutes = 60): bool
    {
        if (! Cache::add('platform-alert:'.$type.':'.$key, true, now()->addMinutes($everyMinutes))) {
            return false;
        }
        $this->notifier->notify($type, $this->people->superadmins(), $title, $body, '/plataforma/saude');

        return true;
    }
}

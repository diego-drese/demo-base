<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\System\PlatformAlerts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Confere se a fila parou (o worker não dá sinal há mais de 5 minutos) e alerta os super administradores, no máximo uma
 * vez por hora (ADR-029). Roda pelo agendador, que não depende da fila; o push e o sino chegam mesmo assim.
 */
#[Signature('notifications:platform-check')]
#[Description('Alerta os super administradores se a fila parou')]
final class PlatformCheckCommand extends Command
{
    public function handle(PlatformAlerts $alerts): int
    {
        $beat = Cache::get('heartbeat:worker');
        $age = is_numeric($beat) ? time() - (int) $beat : null;
        if ($age === null || $age > 300) {
            $alerts->send('platform.queue_stopped', 'A fila parou', 'E-mails e tarefas em segundo plano não estão saindo. Último sinal do worker: '.($age === null ? 'nenhum' : intdiv($age, 60).' min atrás').'.', 'worker', 60);
        }

        return self::SUCCESS;
    }
}

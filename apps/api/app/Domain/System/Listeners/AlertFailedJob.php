<?php

declare(strict_types=1);

namespace App\Domain\System\Listeners;

use App\Domain\System\PlatformAlerts;
use Illuminate\Queue\Events\JobFailed;

/** Uma tarefa em segundo plano desistiu: alerta os super administradores, no máximo uma vez a cada 15 min por tarefa. */
final class AlertFailedJob
{
    public function __construct(private readonly PlatformAlerts $alerts) {}

    public function handle(JobFailed $event): void
    {
        $name = $event->job->resolveName();
        $this->alerts->send('platform.job_failed', 'Uma tarefa falhou: '.class_basename($name), mb_substr($event->exception->getMessage(), 0, 300).' (Horizon → Failed)', $name, 15);
    }
}

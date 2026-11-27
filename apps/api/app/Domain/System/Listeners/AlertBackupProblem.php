<?php

declare(strict_types=1);

namespace App\Domain\System\Listeners;

use App\Domain\System\PlatformAlerts;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

/** Backup falhou, limpeza falhou ou o backup está velho: alerta os super administradores (no lugar do e-mail do pacote). */
final class AlertBackupProblem
{
    public function __construct(private readonly PlatformAlerts $alerts) {}

    public function handle(BackupHasFailed|CleanupHasFailed|UnhealthyBackupWasFound $event): void
    {
        $what = match (true) {
            $event instanceof BackupHasFailed => 'O backup de hoje falhou',
            $event instanceof CleanupHasFailed => 'A limpeza dos backups antigos falhou',
            default => 'O último backup está velho ou faltando',
        };
        $detail = property_exists($event, 'exception') && $event->exception !== null ? $event->exception->getMessage() : 'Veja Plataforma → Backups.';

        $this->alerts->send('platform.backup_failed', $what, mb_substr($detail, 0, 300), $event::class, 60);
    }
}

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// O agendador roda no relógio UTC; o que tem hora marcada ("todo dia às 2h") é na hora local da instalação
// (APP_DISPLAY_TIMEZONE, ADR-033): `->timezone($local)`. O que roda "a cada N minutos" não depende de fuso.
$local = (string) config('app.display_timezone');

// Batimento do agendador: o healthcheck do container confere a data deste arquivo (infra/docker/healthcheck.sh).
Schedule::call(function (): void {
    @touch(storage_path('framework/scheduler-heartbeat'));
    rescue(fn () => Cache::put('heartbeat:scheduler', time(), 600), report: false);
})
    ->everyMinute()
    ->name('scheduler-heartbeat');

// Métricas do Horizon para os gráficos do painel.
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Apaga os eventos da auditoria mais antigos que AUDIT_RETENTION_DAYS (ADR-022) e o que mais for Prunable.
Schedule::command('model:prune')->dailyAt('03:30')->timezone($local);

// Backup diário (ADR-024): limpa os antigos, gera e confere. BACKUP_ENABLED=false desliga.
$backups = static fn (): bool => (bool) config('backup.enabled');
Schedule::command('backup:clean')->dailyAt('02:00')->timezone($local)->onOneServer()->when($backups);
Schedule::command('backup:run')->dailyAt('02:10')->timezone($local)->onOneServer()->when($backups);
Schedule::command('backup:monitor')->dailyAt('06:00')->timezone($local)->onOneServer()->when($backups);

// Notificações (ADR-029): entrega o e-mail e o push na vez (mesmo com a fila parada) e confere se a fila parou.
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping()->name('notifications-send');
Schedule::command('notifications:platform-check')->everyFiveMinutes()->name('notifications-platform-check');

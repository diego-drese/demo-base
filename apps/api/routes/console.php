<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Batimento do agendador: o healthcheck do container confere a data deste arquivo (infra/docker/healthcheck.sh).
Schedule::call(fn () => @touch(storage_path('framework/scheduler-heartbeat')))
    ->everyMinute()
    ->name('scheduler-heartbeat');

// Métricas do Horizon para os gráficos do painel.
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Apaga os eventos da auditoria mais antigos que AUDIT_RETENTION_DAYS (ADR-022) e o que mais for Prunable.
Schedule::command('model:prune')->dailyAt('03:30');

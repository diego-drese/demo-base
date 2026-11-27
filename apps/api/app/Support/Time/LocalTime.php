<?php

declare(strict_types=1);

namespace App\Support\Time;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Datas e fusos (ADR-033). O banco e o Laravel trabalham SEMPRE em UTC; o fuso de quem usa só entra na borda:
 * - ao ler o que a pessoa digitou ("24/11/2026 14:30" é hora local) → `fromLocal()` devolve em UTC, pronto para gravar;
 * - ao mostrar (tela, CSV, e-mail) → `format()` / `toLocal()`;
 * - ao filtrar por dia ("de 01/11 a 30/11") → `dayStart()` / `dayEnd()`, o dia local em UTC.
 *
 * Hoje o fuso é um só, o da instalação (APP_DISPLAY_TIMEZONE). Um projeto que vende para vários países troca só
 * `zone()` (o fuso da pessoa, do cliente…) num bind no AppServiceProvider: o resto do código já passa por aqui.
 */
class LocalTime
{
    /** O fuso em que a pessoa vê e digita as datas. */
    public function zone(): string
    {
        return (string) config('app.display_timezone');
    }

    /** Hora digitada no fuso local ("2026-11-24T14:30") → instante em UTC. */
    public function fromLocal(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, $this->zone())->utc();
    }

    /** Um instante (UTC) no fuso local, para mostrar ou calcular dia/mês. */
    public function toLocal(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone($this->zone());
    }

    public function format(?CarbonInterface $moment, string $format = 'd/m/Y H:i'): ?string
    {
        return $moment === null ? null : $this->toLocal($moment)->format($format);
    }

    /** Agora, no fuso local (para "hoje", "este mês"). */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->zone());
    }

    /** O começo do dia local "2026-11-24", em UTC. */
    public function dayStart(string $day): CarbonImmutable
    {
        return CarbonImmutable::parse($day, $this->zone())->startOfDay()->utc();
    }

    /** O fim do dia local "2026-11-24", em UTC. */
    public function dayEnd(string $day): CarbonImmutable
    {
        return CarbonImmutable::parse($day, $this->zone())->endOfDay()->utc();
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use Carbon\CarbonImmutable;

/**
 * Horário comercial (ADR-029, rodada 07): e-mail e push do que não é crítico esperam abrir. Padrão: segunda a sexta,
 * das 8h às 18h, no fuso da instalação (NOTIFICATIONS_BUSINESS_*).
 */
final class SendWindow
{
    /** O próximo instante dentro do horário comercial, em UTC (pronto para gravar, ADR-033). */
    public function nextOpening(?CarbonImmutable $from = null): CarbonImmutable
    {
        return $this->opening(($from ?? CarbonImmutable::now())->setTimezone((string) config('app.display_timezone')))->utc();
    }

    /** As contas no fuso local: "8h" e "sexta-feira" são da instalação, não de UTC. */
    private function opening(CarbonImmutable $now): CarbonImmutable
    {
        [$startH, $startM] = array_map('intval', explode(':', (string) config('notifications.business_hours.start', '08:00')));
        [$endH, $endM] = array_map('intval', explode(':', (string) config('notifications.business_hours.end', '18:00')));
        $days = (array) config('notifications.business_hours.days', [1, 2, 3, 4, 5]);

        for ($offset = 0; $offset < 8; $offset++) {
            $day = $now->addDays($offset);
            if (! in_array($day->dayOfWeekIso, $days, true)) {
                continue;
            }
            $open = $day->setTime($startH, $startM);
            $close = $day->setTime($endH, $endM);
            if ($offset === 0 && $now->betweenIncluded($open, $close)) {
                return $now;
            }
            if ($now->lessThan($open)) {
                return $open;
            }
        }

        return $now;
    }
}

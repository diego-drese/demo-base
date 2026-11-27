<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Enums;

enum DeliveryStatus: string
{
    /** Esperando a vez (horário comercial ou nova tentativa). */
    case Pending = 'pending';
    case Sent = 'sent';
    /** Desistiu depois das tentativas. */
    case Failed = 'failed';
    /** Não havia como (a pessoa desligou, sem e-mail, sem aparelho com push). */
    case Skipped = 'skipped';
}

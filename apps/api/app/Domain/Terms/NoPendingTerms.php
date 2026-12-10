<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use App\Domain\Terms\Ports\PendingTerms;

/**
 * O PendingTerms com o módulo Terms desligado em Plataforma → Módulos (ADR-037): nada a aceitar, ninguém é barrado.
 * Os documentos e os aceites continuam no banco e voltam a valer quando o módulo for ligado.
 */
final class NoPendingTerms implements PendingTerms
{
    public function pending(string $front, string $accountType, int $accountId): array
    {
        return [];
    }

    public function signature(string $front): string
    {
        return '';
    }
}

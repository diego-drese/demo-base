<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use App\Support\Modules\Module;

/**
 * Módulo Audit (ADR-022): a leitura da auditoria (rótulos, histórico de um registro) e a tabela `audit_events`.
 * A gravação fica no núcleo comum (`App\Domain\Shared\Audit`: AuditLogger e o trait Audited), porque todo módulo audita.
 */
final class AuditModule extends Module
{
    public function name(): string
    {
        return 'Audit';
    }

    public function label(): string
    {
        return 'Auditoria';
    }

    public function description(): string
    {
        return 'A tela Auditoria. O registro continua sempre, mesmo desligado.';
    }

    /** Módulo da casca: ligado até alguém desligar em Plataforma → Módulos (ADR-037). */
    public function enabledByDefault(): bool
    {
        return true;
    }
}

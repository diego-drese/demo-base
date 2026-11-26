<?php

declare(strict_types=1);

namespace App\Domain\System\Ports;

/**
 * A identidade da instalação para os outros módulos (ADR-028): o nome que aparece nas telas e nos e-mails, e as cores
 * do tema claro (os e-mails usam). Lido na hora (a fila e os processos longos não guardam valor velho).
 */
interface Branding
{
    public function name(): string;

    /** @return array<string, string> chave do token => #RRGGBB (tema claro) */
    public function colors(): array;
}

<?php

declare(strict_types=1);

namespace App\Domain\Example;

use App\Support\Modules\Module;

/**
 * Módulo de EXEMPLO (ADR-012/026): Contatos, com todos os tipos de campo, a tela Resource e um painel com gráficos.
 * Serve para copiar o jeito de fazer. `make remove-example` apaga tudo dele, sem quebrar a casca.
 */
final class ExampleModule extends Module
{
    public function name(): string
    {
        return 'Example';
    }
}

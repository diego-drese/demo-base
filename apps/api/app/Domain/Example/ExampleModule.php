<?php

declare(strict_types=1);

namespace App\Domain\Example;

use App\Support\Menu\MenuEntry;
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

    /** O painel é uma tela Vue: entra no menu por aqui (a tela Contatos é Resource e entra sozinha). ADR-031. */
    public function menu(): array
    {
        return [MenuEntry::make('/cadastros/painel-de-contatos', 'Painel de contatos', 'Cadastros', 'chart', 'example.contacts.view', 20)];
    }
}

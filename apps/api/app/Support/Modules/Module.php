<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Support\Menu\MenuEntry;
use Illuminate\Support\Str;

/**
 * Um módulo de domínio (ADR-016; base: seadv2/rodaro). Cada um tem a sua pasta em app/Domain/<Nome>, esta classe em
 * app/Domain/<Nome>/<Nome>Module.php e uma linha em config/modules.php. Crie com `make module n=Nome`.
 *
 * O módulo é dono das suas regras, models e tabelas. Outro módulo só usa o que ele expõe em Ports (interfaces) e
 * Events (o que aconteceu). O teste de arquitetura barra o resto.
 */
abstract class Module
{
    /** Nome do módulo, igual à pasta em app/Domain (ex.: "Contacts"). */
    abstract public function name(): string;

    /** Registro feito no boot da aplicação (gates, observers…). Padrão: nada. */
    public function boot(): void {}

    /**
     * Implementações das portas do módulo: [Interface::class => Implementacao::class]. O adaptador pode estar em
     * app/Infrastructure; o domínio só conhece a interface.
     *
     * @return array<class-string, class-string>
     */
    public function bindings(): array
    {
        return [];
    }

    /**
     * Listeners deste módulo para eventos de qualquer módulo: [Evento::class => [Listener::class, ...]].
     *
     * @return array<class-string, list<class-string>>
     */
    public function listeners(): array
    {
        return [];
    }

    /**
     * Permissões que não vêm de rota nem de tela (ADR-031): o código confere com `$user->can('products.update_price')`.
     * O `permissions:sync` as cadastra; se saírem daqui, ficam órfãs.
     *
     *   return ['products.update_price' => ['Produtos', 'Atualizar o preço']];
     *
     * @return array<string, array{0: string, 1: string}> nome => [grupo, rótulo]
     */
    public function permissions(): array
    {
        return [];
    }

    /**
     * Itens de menu das telas Vue deste módulo (as telas Resource entram sozinhas). ADR-031.
     *
     * @return list<MenuEntry>
     */
    public function menu(): array
    {
        return [];
    }

    /** Pasta das migrations do módulo (database/migrations/<modulo>). */
    public function migrationsPath(): string
    {
        return database_path('migrations/'.$this->slug());
    }

    /** Arquivo de rotas HTTP do módulo (routes/modules/<modulo>.php), montado em /api/v1. */
    public function routesPath(): string
    {
        return base_path('routes/modules/'.$this->slug().'.php');
    }

    public function slug(): string
    {
        return Str::snake($this->name());
    }
}

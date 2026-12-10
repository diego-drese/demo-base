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
 *
 * Liga e desliga (ADR-037): o super administrador libera cada módulo para o cliente em Plataforma → Módulos. Desligado,
 * o módulo some (menu, telas, ajuda, permissões, rotas 404, ouvintes), mas as tabelas e os dados ficam.
 */
abstract class Module
{
    /** Nome do módulo, igual à pasta em app/Domain (ex.: "Contacts"). */
    abstract public function name(): string;

    /** O nome para as pessoas (Plataforma → Módulos). */
    public function label(): string
    {
        return $this->name();
    }

    /** O que o módulo entrega, em uma linha (Plataforma → Módulos). */
    public function description(): string
    {
        return '';
    }

    /** Pode ser desligado em Plataforma → Módulos? Só o que o sistema precisa para abrir diz que não (System, Identity). */
    public function canBeDisabled(): bool
    {
        return true;
    }

    /**
     * Ligado enquanto ninguém mexeu na chave? Módulo novo nasce DESLIGADO: só aparece para o cliente quando você liberar.
     * No dev (local) e nos testes, todo módulo nasce ligado. Os módulos da casca dizem que sim.
     */
    public function enabledByDefault(): bool
    {
        return false;
    }

    /**
     * Módulos sem os quais este não funciona, pelo nome (`['Notifications']`: o nome, não a classe, para não depender de
     * dentro de outro módulo). Não liga sem eles; eles não desligam com este ligado.
     *
     * @return list<string>
     */
    public function requires(): array
    {
        return [];
    }

    /**
     * Com o módulo desligado, quem usa as portas dele recebe estas implementações (que não fazem nada) no lugar das de
     * bindings(): [Interface::class => Implementacao::class]. Ex.: Notifications desligado = Notifier que não avisa.
     *
     * @return array<class-string, class-string>
     */
    public function whenDisabled(): array
    {
        return [];
    }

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

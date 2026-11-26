<?php

declare(strict_types=1);

namespace App\Http\Panel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;

/**
 * Descobre o catálogo de permissões (ADR-010) no que o sistema já declara, sem lista mantida à mão:
 *   1. rotas com ->permission('nome', 'Grupo', 'Rótulo');
 *   2. as telas de config/screens.php: permission() ("Ver …"), managePermission() ("Cadastrar e alterar …") e a
 *      permissão de cada ação própria;
 *   3. config/permissions.php (as que não vêm de rota nem tela).
 * A primeira declaração de um nome vale.
 */
final class PermissionDiscovery
{
    public function __construct(private readonly Router $router) {}

    /**
     * @return list<array{name: string, group: string, label: string}>
     */
    public function all(): array
    {
        $found = [];
        $add = function (string $name, string $group, string $label) use (&$found): void {
            $found[$name] ??= ['name' => $name, 'group' => $group, 'label' => $label];
        };

        foreach ($this->router->getRoutes() as $route) {
            $permission = $route->getAction('permission');
            if (is_array($permission)) {
                $add($permission['name'], $permission['group'], $permission['label']);
            }
        }

        foreach (config('screens.resources', []) as $class) {
            /** @var resource<Model> $screen */
            $screen = app($class);
            // system.* é do super administrador (ADR-019), não é permissão de perfil.
            if (str_starts_with($screen->permission(), 'system.')) {
                continue;
            }
            $add($screen->permission(), $class::group(), 'Ver '.mb_strtolower($class::label()));
            $manage = $screen->managePermission();
            if ($manage !== null) {
                $add($manage, $class::group(), 'Cadastrar e alterar '.mb_strtolower($class::label()));
            }
            foreach ($screen->actions() as $action) {
                if ($action->permission() !== null && ! str_starts_with($action->permission(), 'system.')) {
                    $add($action->permission(), $class::group(), $class::label().': '.mb_strtolower($action->label()));
                }
            }
        }

        foreach (config('permissions', []) as $name => $info) {
            $add($name, $info['group'], $info['label']);
        }

        return array_values($found);
    }
}

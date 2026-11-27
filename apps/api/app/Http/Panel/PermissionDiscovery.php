<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;
use LogicException;

/**
 * Descobre o catálogo de permissões (ADR-010) no que o sistema já declara, sem lista mantida à mão:
 *   1. rotas com ->permission('nome', 'Grupo', 'Rótulo');
 *   2. o permissions() de cada módulo (as que não vêm de rota nem tela, ex.: "atualizar o preço", ADR-031);
 *   3. config/permissions.php (as que não são de módulo nenhum);
 *   4. as telas de config/screens.php: permission() ("Ver …"), managePermission() ("Cadastrar e alterar …") e a
 *      permissão de cada ação própria. Estas só completam: uma ação pode reaproveitar uma permissão já declarada.
 * Nas declarações 1 a 3 cada nome é único: repetido com outro grupo ou rótulo, o sync para e diz onde (ADR-031).
 */
final class PermissionDiscovery
{
    public function __construct(private readonly Router $router, private readonly ModuleRegistry $modules) {}

    /**
     * @return list<array{name: string, group: string, label: string, source: string}> source = de onde veio ("Rota x · Tela Usuários")
     */
    public function all(): array
    {
        $found = [];
        $from = [];
        /** @var array<string, list<string>> $origins todas as declarações de cada permissão, para a coluna Origem */
        $origins = [];
        $origin = function (string $name, string $where) use (&$origins): void {
            if (! in_array($where, $origins[$name] ?? [], true)) {
                $origins[$name][] = $where;
            }
        };
        // Declaração explícita (rota, módulo, config): o mesmo nome com outro grupo ou rótulo é conflito.
        $declare = function (string $name, string $group, string $label, string $source, string $where) use (&$found, &$from, $origin): void {
            if (isset($found[$name]) && ($found[$name]['group'] !== $group || $found[$name]['label'] !== $label)) {
                throw new LogicException("Permissão {$name} declarada de dois jeitos: \"{$found[$name]['group']} / {$found[$name]['label']}\" em {$from[$name]} e \"{$group} / {$label}\" em {$source}. Use o mesmo grupo e rótulo, ou outro nome.");
            }
            $found[$name] ??= ['name' => $name, 'group' => $group, 'label' => $label];
            $from[$name] ??= $source;
            $origin($name, $where);
        };
        // Das telas, o rótulo é montado ("Ver …"): só entra se ninguém declarou (uma ação pode reaproveitar users.manage).
        $derive = function (string $name, string $group, string $label, string $where) use (&$found, $origin): void {
            $found[$name] ??= ['name' => $name, 'group' => $group, 'label' => $label];
            $origin($name, $where);
        };

        foreach ($this->router->getRoutes() as $route) {
            $permission = $route->getAction('permission');
            if (is_array($permission)) {
                $declare($permission['name'], $permission['group'], $permission['label'], 'a rota '.($route->getName() ?? $route->uri()), 'Rota '.($route->getName() ?? $route->uri()));
            }
        }

        foreach ($this->modules->all() as $module) {
            foreach ($module->permissions() as $name => [$group, $label]) {
                $declare($name, $group, $label, $module::class, 'Módulo '.$module->name());
            }
        }

        foreach (config('permissions', []) as $name => $info) {
            $declare($name, $info['group'], $info['label'], 'config/permissions.php', 'config/permissions.php');
        }

        foreach (config('screens.resources', []) as $class) {
            /** @var resource<Model> $screen */
            $screen = app($class);
            // system.* é do super administrador (ADR-019), não é permissão de perfil.
            if (str_starts_with($screen->permission(), 'system.')) {
                continue;
            }
            $derive($screen->permission(), $class::group(), 'Ver '.mb_strtolower($class::label()), 'Tela '.$class::label());
            $manage = $screen->managePermission();
            if ($manage !== null) {
                $derive($manage, $class::group(), 'Cadastrar e alterar '.mb_strtolower($class::label()), 'Tela '.$class::label());
            }
            foreach ($screen->actions() as $action) {
                if ($action->permission() !== null && ! str_starts_with($action->permission(), 'system.')) {
                    $derive($action->permission(), $class::group(), $class::label().': '.mb_strtolower($action->label()), 'Tela '.$class::label());
                }
            }
        }

        return array_values(array_map(static fn (array $permission) => [...$permission, 'source' => implode(' · ', $origins[$permission['name']] ?? [])], $found));
    }
}

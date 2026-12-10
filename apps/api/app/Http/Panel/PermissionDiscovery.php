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
     * @return list<array{name: string, group: string, label: string, source: string, module: ?string}> source = de onde veio ("Rota x · Tela Usuários"); module = o módulo que pode ser desligado de onde ela vem (ADR-037)
     */
    public function all(): array
    {
        $found = [];
        $from = [];
        /** @var array<string, list<string>> $origins todas as declarações de cada permissão, para a coluna Origem */
        $origins = [];
        /** @var array<string, list<?string>> $owners os módulos de cada declaração (null = de nenhum que desliga) */
        $owners = [];
        $origin = function (string $name, string $where, ?string $module = null) use (&$origins, &$owners): void {
            if (! in_array($where, $origins[$name] ?? [], true)) {
                $origins[$name][] = $where;
            }
            $owners[$name][] = $module;
        };
        // Declaração explícita (rota, módulo, config): o mesmo nome com outro grupo ou rótulo é conflito.
        $declare = function (string $name, string $group, string $label, string $source, string $where, ?string $module = null) use (&$found, &$from, $origin): void {
            if (isset($found[$name]) && ($found[$name]['group'] !== $group || $found[$name]['label'] !== $label)) {
                throw new LogicException("Permissão {$name} declarada de dois jeitos: \"{$found[$name]['group']} / {$found[$name]['label']}\" em {$from[$name]} e \"{$group} / {$label}\" em {$source}. Use o mesmo grupo e rótulo, ou outro nome.");
            }
            $found[$name] ??= ['name' => $name, 'group' => $group, 'label' => $label];
            $from[$name] ??= $source;
            $origin($name, $where, $module);
        };
        // Das telas, o rótulo é montado ("Ver …"): só entra se ninguém declarou (uma ação pode reaproveitar users.manage).
        $derive = function (string $name, string $group, string $label, string $where, ?string $module) use (&$found, $origin): void {
            $found[$name] ??= ['name' => $name, 'group' => $group, 'label' => $label];
            $origin($name, $where, $module);
        };

        foreach ($this->router->getRoutes() as $route) {
            $permission = $route->getAction('permission');
            if (is_array($permission)) {
                $module = null;
                foreach ($route->gatherMiddleware() as $middleware) {
                    if (is_string($middleware) && str_starts_with($middleware, 'module:')) {
                        $module = substr($middleware, 7);
                    }
                }
                $declare($permission['name'], $permission['group'], $permission['label'], 'a rota '.($route->getName() ?? $route->uri()), 'Rota '.($route->getName() ?? $route->uri()), $module);
            }
        }

        foreach ($this->modules->all() as $module) {
            foreach ($module->permissions() as $name => [$group, $label]) {
                $declare($name, $group, $label, $module::class, 'Módulo '.$module->name(), $module->canBeDisabled() ? $module->name() : null);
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
            $module = $class::module();
            $derive($screen->permission(), $class::group(), 'Ver '.mb_strtolower($class::label()), 'Tela '.$class::label(), $module);
            $manage = $screen->managePermission();
            if ($manage !== null) {
                $derive($manage, $class::group(), 'Cadastrar e alterar '.mb_strtolower($class::label()), 'Tela '.$class::label(), $module);
            }
            foreach ($screen->actions() as $action) {
                if ($action->permission() !== null && ! str_starts_with($action->permission(), 'system.')) {
                    $derive($action->permission(), $class::group(), $class::label().': '.mb_strtolower($action->label()), 'Tela '.$class::label(), $module);
                }
            }
        }

        // Uma permissão declarada em dois módulos (ou num módulo e fora dele) só some quando todos os de onde vem desligam:
        // fica com o módulo só se todas as declarações forem do mesmo.
        $moduleOf = static function (string $name) use ($owners): ?string {
            $modules = array_unique($owners[$name] ?? [null]);

            return count($modules) === 1 ? $modules[0] : null;
        };

        return array_values(array_map(static fn (array $permission) => [...$permission, 'source' => implode(' · ', $origins[$permission['name']] ?? []), 'module' => $moduleOf($permission['name'])], $found));
    }
}

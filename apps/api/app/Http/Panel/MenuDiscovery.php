<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Support\Menu\MenuEntry;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Descobre o menu de cada app no que o código declara (ADR-031), como o PermissionDiscovery faz com as permissões:
 *   1. config/menu.php (`items`, e o ícone e a ordem de cada grupo);
 *   2. o menu() de cada módulo (telas Vue);
 *   3. as telas Resource de config/screens.php (icon, menuGroup, menuLabel, menuOrder, inMenu).
 * Cada endereço é único em cada app: repetido, o sync para e diz onde. Cada item guarda o seu módulo (ADR-037): com o
 * módulo desligado, ele sai do menu.
 */
final class MenuDiscovery
{
    public const string PLATFORM_PREFIX = '/plataforma';

    public function __construct(private readonly ModuleRegistry $modules) {}

    /**
     * @return list<array{app: string, kind: string, key: string, area: string, label: string, group: ?string, icon: string, order: int, permission: ?string, source: string, module: ?string}>
     */
    public function all(): array
    {
        /** @var array<string, array{entry: MenuEntry, from: string, where: string, module: ?string}> $items */
        $items = [];
        $add = function (MenuEntry $entry, string $from, string $where, ?string $module = null) use (&$items): void {
            $key = $entry->app.' '.$entry->path;
            if (isset($items[$key])) {
                throw new LogicException("Menu: o endereço {$entry->path} (app {$entry->app}) aparece em {$items[$key]['from']} e em {$from}. Cada endereço é único.");
            }
            $items[$key] = ['entry' => $entry, 'from' => $from, 'where' => $where, 'module' => $module];
        };

        foreach ((array) config('menu.items') as $item) {
            $add(MenuEntry::fromArray($item), 'config/menu.php', 'config/menu.php');
        }
        foreach ($this->modules->all() as $module) {
            foreach ($module->menu() as $entry) {
                $add($entry, $module::class, 'Módulo '.$module->name().' (menu())', $module->canBeDisabled() ? $module->name() : null);
            }
        }
        foreach ((array) config('screens.resources') as $class) {
            /** @var class-string<resource<Model>> $class */
            if ($class::inMenu()) {
                $add(MenuEntry::make($class::path(), $class::menuLabel(), $class::menuGroup(), $class::icon(), app($class)->permission(), $class::menuOrder()), $class, 'Tela '.$class::label().' ('.class_basename($class).')', $class::module());
            }
        }

        $rows = [];
        $groups = [];
        foreach ($items as ['entry' => $entry, 'where' => $where, 'module' => $module]) {
            $area = self::area($entry->path);
            $rows[] = ['app' => $entry->app, 'kind' => 'item', 'key' => $entry->path, 'area' => $area, 'label' => $entry->label, 'group' => $entry->group, 'icon' => $entry->icon, 'order' => $entry->order, 'permission' => $entry->permission, 'source' => $where, 'module' => $module];
            $groups[$entry->app.' '.$entry->group] ??= ['app' => $entry->app, 'label' => $entry->group, 'area' => $area];
        }
        foreach ($groups as $group) {
            $declared = (array) config("menu.groups.{$group['app']}.{$group['label']}", []);
            $rows[] = [
                'app' => $group['app'], 'kind' => 'group', 'key' => 'grupo:'.$group['label'], 'area' => $group['area'], 'label' => $group['label'],
                'group' => null, 'icon' => (string) ($declared['icon'] ?? 'folder'), 'order' => (int) ($declared['order'] ?? 100), 'permission' => null,
                'source' => $declared === [] ? 'Grupo dos itens (sem ícone em config/menu.php)' : 'config/menu.php (groups)', 'module' => null,
            ];
        }

        return $rows;
    }

    public static function area(string $path): string
    {
        return $path === self::PLATFORM_PREFIX || str_starts_with($path, self::PLATFORM_PREFIX.'/') ? 'platform' : 'main';
    }
}

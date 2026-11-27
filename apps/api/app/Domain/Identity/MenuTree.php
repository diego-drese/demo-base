<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\MenuItem;
use App\Domain\Identity\Models\User;

/**
 * O menu de um app para uma pessoa (ADR-031): grupos com ícone e itens com ícone, na ordem, só com o que ela pode ver
 * (o item com permissão que ela não tem some; grupo vazio some). Duas áreas: `main` (o sistema) e `platform` (a área do
 * super administrador, ADR-027). A troca feita em Plataforma → Menus vale por cima do código.
 */
final class MenuTree
{
    /**
     * @return array{main: list<array{label: string, icon: string, items: list<array{label: string, to: string, icon: string}>}>, platform: list<array{label: string, icon: string, items: list<array{label: string, to: string, icon: string}>}>}
     */
    public function for(Account $account, string $app): array
    {
        $rows = MenuItem::query()->current()->where('app', $app)->get();
        // O item guarda o grupo pelo nome do código (default_label do grupo), mesmo que o grupo tenha sido renomeado.
        $groups = $rows->where('kind', 'group')->keyBy(fn (MenuItem $group) => $group->default_label);

        $tree = ['main' => [], 'platform' => []];
        foreach (['main', 'platform'] as $area) {
            $byGroup = [];
            foreach ($rows->where('kind', 'item')->where('area', $area)->where('hidden', false) as $item) {
                if ($item->permission !== null && ! ($account instanceof User && $account->can($item->permission))) {
                    continue;
                }
                $byGroup[(string) $item->effectiveGroup()][] = $item;
            }

            $built = [];
            foreach ($byGroup as $name => $items) {
                $group = $groups->get($name);
                if ($group?->hidden) {
                    continue;
                }
                usort($items, static fn (MenuItem $a, MenuItem $b) => [$a->effectiveOrder(), $a->effectiveLabel()] <=> [$b->effectiveOrder(), $b->effectiveLabel()]);
                $built[] = [
                    'order' => $group?->effectiveOrder() ?? 100,
                    'label' => $group?->effectiveLabel() ?? $name,
                    'icon' => $group?->effectiveIcon() ?? 'folder',
                    'items' => array_map(static fn (MenuItem $item) => ['label' => $item->effectiveLabel(), 'to' => $item->key, 'icon' => $item->effectiveIcon()], $items),
                ];
            }
            usort($built, static fn (array $a, array $b) => [$a['order'], $a['label']] <=> [$b['order'], $b['label']]);
            $tree[$area] = array_map(static function (array $group): array {
                unset($group['order']);

                return $group;
            }, $built);
        }

        return $tree;
    }
}

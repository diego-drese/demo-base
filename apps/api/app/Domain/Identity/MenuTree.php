<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\MenuItem;
use App\Domain\Identity\Models\User;
use App\Support\Cache\AppCache;
use App\Support\Modules\ModuleSwitch;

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
        // Quem vê o quê depende só do perfil (ou de ser super administrador): o menu pronto fica no cache por app e perfil
        // (grupo "menu", ADR-035). Mudou um item de menu ou um perfil, o grupo é limpo.
        $who = match (true) {
            ! $account instanceof User => 'cliente',
            $account->is_superadmin => 'super',
            default => 'perfil-'.($account->role_id ?? 'nenhum'),
        };

        return AppCache::remember('menu', "{$app}:{$who}", fn (): array => $this->build($account, $app));
    }

    /** @return array{main: list<array<string, mixed>>, platform: list<array<string, mixed>>} */
    private function build(Account $account, string $app): array
    {
        // Item de módulo desligado em Plataforma → Módulos não entra (ADR-037). Ligar ou desligar limpa o cache.
        $switch = app(ModuleSwitch::class);
        $rows = MenuItem::query()->current()->where('app', $app)->get()
            ->filter(static fn (MenuItem $item): bool => $item->module === null || $switch->enabled($item->module));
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

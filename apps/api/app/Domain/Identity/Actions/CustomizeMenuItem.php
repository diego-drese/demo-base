<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\MenuItem;
use DomainException;

/**
 * Trocar um item ou grupo do menu na tela (ADR-031). Guarda só o que difere do código: escolher de novo o valor do código
 * limpa a troca daquele campo, e o código volta a mandar nele.
 */
final class CustomizeMenuItem
{
    /** @param  array{label?: ?string, group?: ?string, icon?: ?string, order?: int|string|null, hidden?: bool}  $data */
    public function __invoke(MenuItem $item, array $data): MenuItem
    {
        $label = trim((string) ($data['label'] ?? ''));
        if ($label === '') {
            throw new DomainException('Informe o nome.');
        }
        $group = $item->kind === 'item' ? (string) ($data['group'] ?? $item->default_group) : null;
        if ($item->kind === 'item' && ! MenuItem::query()->where('app', $item->app)->where('kind', 'group')->where('default_label', $group)->exists()) {
            throw new DomainException('Escolha um grupo do mesmo app.');
        }
        $icon = (string) ($data['icon'] ?? $item->default_icon);
        $order = ($data['order'] ?? null) === null || $data['order'] === '' ? $item->default_order : (int) $data['order'];

        $item->fill([
            'label' => $label === $item->default_label ? null : $label,
            'group_label' => $item->kind === 'group' || $group === $item->default_group ? null : $group,
            'icon' => $icon === $item->default_icon ? null : $icon,
            'sort' => $order === $item->default_order ? null : $order,
            'hidden' => (bool) ($data['hidden'] ?? false),
        ])->save();

        return $item;
    }
}

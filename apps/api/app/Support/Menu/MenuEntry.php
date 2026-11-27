<?php

declare(strict_types=1);

namespace App\Support\Menu;

/**
 * Um item de menu declarado no código (ADR-031): as telas Vue que não são Resource (as Resource entram sozinhas). Fica no
 * `menu()` do módulo dono ou em config/menu.php:
 *
 *   MenuEntry::make('/plataforma/saude', 'Saúde do sistema', 'Operação', 'activity', permission: 'system.panel');
 *
 * O endereço é único em cada app. O ícone é um nome do UiIcon (packages/ui/src/icons.ts).
 */
final readonly class MenuEntry
{
    private function __construct(
        public string $path,
        public string $label,
        public string $group,
        public string $icon,
        public ?string $permission,
        public int $order,
        public string $app,
    ) {}

    /** @param  'web'|'portal'|string  $app  o app em que o item aparece */
    public static function make(string $path, string $label, string $group, string $icon = 'list', ?string $permission = null, int $order = 50, string $app = 'web'): self
    {
        return new self($path, $label, $group, $icon, $permission, $order, $app);
    }

    /** @param  array{path: string, label: string, group: string, icon?: string, permission?: ?string, order?: int, app?: string}  $item  (config/menu.php) */
    public static function fromArray(array $item): self
    {
        return new self($item['path'], $item['label'], $item['group'], $item['icon'] ?? 'list', $item['permission'] ?? null, (int) ($item['order'] ?? 50), $item['app'] ?? 'web');
    }
}

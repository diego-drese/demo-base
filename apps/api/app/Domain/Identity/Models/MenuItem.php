<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Shared\Audit\Audited;
use App\Support\Cache\AppCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Um grupo ou item do menu de um app (ADR-031). `default_*` vem do código e o `permissions:sync` sempre atualiza;
 * `label`, `group_label`, `icon`, `sort` e `hidden` são a troca feita em Plataforma → Menus (nulo = vale o código).
 *
 * @property int $id
 * @property string $app web | portal
 * @property string $kind group | item
 * @property string $key o endereço (item) ou "grupo:<nome>" (grupo)
 * @property string $area main | platform
 * @property string|null $module o módulo que pode ser desligado (ADR-037), ou null
 * @property string $default_label
 * @property ?string $default_group
 * @property string $default_icon
 * @property int $default_order
 * @property ?string $permission
 * @property ?string $source de onde vem no código ("Tela Usuários (UsersScreen)", "Módulo System (menu())", "config/menu.php")
 * @property ?string $label
 * @property ?string $group_label
 * @property ?string $icon
 * @property ?int $sort
 * @property bool $hidden
 * @property ?CarbonImmutable $orphaned_at
 */
final class MenuItem extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected array $auditIgnored = ['orphaned_at', 'source', 'default_label', 'default_group', 'default_icon', 'default_order', 'area', 'permission'];

    protected function casts(): array
    {
        return ['default_order' => 'integer', 'sort' => 'integer', 'hidden' => 'boolean', 'orphaned_at' => 'immutable_datetime'];
    }

    /** @param  Builder<self>  $query */
    protected static function booted(): void
    {
        // Mudou um item (Plataforma → Menus ou o sync): os menus prontos em cache saem (ADR-035).
        // Só se mudou de fato: o sync salva todos os itens a cada `make migrate`.
        self::saved(static fn (self $item) => $item->wasRecentlyCreated || $item->wasChanged() ? AppCache::forget('menu') : null);
        self::deleted(static fn () => AppCache::forget('menu'));
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('orphaned_at');
    }

    public function effectiveLabel(): string
    {
        return $this->label ?? $this->default_label;
    }

    public function effectiveGroup(): ?string
    {
        return $this->group_label ?? $this->default_group;
    }

    public function effectiveIcon(): string
    {
        return $this->icon ?? $this->default_icon;
    }

    public function effectiveOrder(): int
    {
        return $this->sort ?? $this->default_order;
    }

    /** Alguém trocou algo na tela (o código não vale mais para algum campo). */
    public function customized(): bool
    {
        return $this->label !== null || $this->group_label !== null || $this->icon !== null || $this->sort !== null || $this->hidden;
    }

    public function auditLabel(): string
    {
        return ($this->kind === 'group' ? 'Grupo ' : '').$this->effectiveLabel().' ('.$this->app.')';
    }
}

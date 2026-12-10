<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Support\Cache\AppCache;
use App\Support\Modules\ModuleSwitch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma permissão do catálogo ("recurso.acao", com grupo e rótulo para a tela de perfis). Ninguém cadastra à mão: o
 * `permissions:sync` lê as rotas, as telas e os módulos e grava aqui (ADR-010/031). O super administrador pode trocar o
 * rótulo e o grupo como aparecem em Perfis (`custom_*`); o código continua atualizando o padrão.
 *
 * @property int $id
 * @property string $name
 * @property string $group
 * @property string|null $module o módulo que pode ser desligado (ADR-037), ou null
 * @property string $label
 * @property ?string $source de onde vem no código ("Rota x · Tela Usuários · Módulo Products")
 * @property ?string $custom_label
 * @property ?string $custom_group
 * @property ?CarbonImmutable $orphaned_at
 */
final class Permission extends Model
{
    protected $fillable = ['name', 'group', 'label', 'source', 'module', 'custom_label', 'custom_group', 'orphaned_at'];

    protected function casts(): array
    {
        return ['orphaned_at' => 'immutable_datetime'];
    }

    public function effectiveLabel(): string
    {
        return $this->custom_label ?? $this->label;
    }

    public function effectiveGroup(): string
    {
        return $this->custom_group ?? $this->group;
    }

    /** @param Builder<self> $query */
    protected static function booted(): void
    {
        // Mudou o nome, o grupo ou a situação: o catálogo em cache sai (ADR-035).
        self::saved(static fn (self $permission) => $permission->wasRecentlyCreated || $permission->wasChanged() ? AppCache::forget('permissoes') : null);
        self::deleted(static fn () => AppCache::forget('permissoes'));
    }

    /**
     * O catálogo atual (sem as órfãs), do cache: a tela de Perfis monta os grupos com ele.
     *
     * @return list<array{name: string, group: string, label: string}>
     */
    public static function catalog(): array
    {
        return AppCache::remember('permissoes', 'catalog', static fn (): array => self::query()->current()->get()
            // A permissão de módulo desligado em Plataforma → Módulos some da tela Perfis (ADR-037). O cache é limpo ao trocar.
            ->filter(static fn (self $permission): bool => $permission->module === null || app(ModuleSwitch::class)->enabled($permission->module))
            ->sortBy(fn (self $permission) => $permission->effectiveGroup().' '.$permission->effectiveLabel())
            ->map(fn (self $permission): array => ['name' => $permission->name, 'group' => $permission->effectiveGroup(), 'label' => $permission->effectiveLabel()])
            ->values()->all());
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('orphaned_at');
    }
}

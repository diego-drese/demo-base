<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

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
 * @property string $label
 * @property ?string $source de onde vem no código ("Rota x · Tela Usuários · Módulo Products")
 * @property ?string $custom_label
 * @property ?string $custom_group
 * @property ?CarbonImmutable $orphaned_at
 */
final class Permission extends Model
{
    protected $fillable = ['name', 'group', 'label', 'source', 'custom_label', 'custom_group', 'orphaned_at'];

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
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('orphaned_at');
    }
}

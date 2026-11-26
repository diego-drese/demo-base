<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma permissão do catálogo ("recurso.acao", com grupo e rótulo para a tela de perfis). Ninguém cadastra à mão: o
 * `permissions:sync` lê as rotas e as telas e grava aqui (ADR-010).
 *
 * @property int $id
 * @property string $name
 * @property string $group
 * @property string $label
 * @property ?CarbonImmutable $orphaned_at
 */
final class Permission extends Model
{
    protected $fillable = ['name', 'group', 'label', 'orphaned_at'];

    protected function casts(): array
    {
        return ['orphaned_at' => 'immutable_datetime'];
    }

    /** @param Builder<self> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('orphaned_at');
    }
}

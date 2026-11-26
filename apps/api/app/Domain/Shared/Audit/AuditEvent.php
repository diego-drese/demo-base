<?php

declare(strict_types=1);

namespace App\Domain\Shared\Audit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Um evento da auditoria (ADR-022). Só inclusão: alterar ou apagar pelo model é erro. Os antigos saem pelo
 * `model:prune` agendado, depois de `audit.retention_days` dias.
 *
 * @property int $id
 * @property Carbon $occurred_at
 * @property string $actor_type user | system
 * @property int|null $actor_id
 * @property string|null $actor_name
 * @property string $action ex.: "user.updated", "auth.login"
 * @property string|null $resource_type
 * @property string|null $resource_id
 * @property string|null $resource_label
 * @property array<string, mixed>|null $changes ['before' => [...], 'after' => [...]]
 * @property array<string, mixed>|null $metadata
 * @property string $origin web | comando | fila
 * @property string|null $ip
 * @property string|null $user_agent
 */
final class AuditEvent extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'changes' => 'array', 'metadata' => 'array', 'actor_id' => 'integer'];
    }

    protected static function booted(): void
    {
        self::updating(static fn () => throw new LogicException('A auditoria é só de inclusão.'));
        self::deleting(static fn () => throw new LogicException('A auditoria é só de inclusão.'));
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('occurred_at', '<', now()->subDays(max(1, (int) config('audit.retention_days'))));
    }
}

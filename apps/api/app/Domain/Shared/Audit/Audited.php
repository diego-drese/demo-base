<?php

declare(strict_types=1);

namespace App\Domain\Shared\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Grava na auditoria criar, alterar (antes → depois, só o que mudou), apagar e restaurar o registro (ADR-022; base:
 * seadv2). Basta `use Audited;` no model.
 *
 * O model pode declarar:
 * - `protected array $auditIgnored = ['views']`: colunas que mudam sozinhas e não interessam;
 * - `protected array $auditRelations = ['role_id' => Role::class]`: grava o nome do registro ligado, não o número;
 * - `auditLabel(): string`: o nome do registro na auditoria (padrão: name, title, email...);
 * - `auditValue(string $key, mixed $value): mixed`: o valor como a pessoa entende (código da cidade → nome).
 * Senha, segredos e tokens nunca entram (AuditLogger::sensitive).
 *
 * @mixin Model
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(static function (Model $model): void {
            /** @var Model&self $model */
            $after = $model->auditValues(array_keys($model->getAttributes()), fn (string $key) => $model->getAttribute($key));
            $model->writeAudit('created', $after === [] ? [] : ['after' => $after]);
        });

        static::updated(static function (Model $model): void {
            /** @var Model&self $model */
            $keys = array_keys($model->getChanges());
            // No "updated" o original ainda é o de antes de salvar.
            $after = $model->auditValues($keys, fn (string $key) => $model->getAttribute($key));
            unset($after['deleted_at']);
            if ($after === []) {
                return;
            }
            $before = $model->auditValues(array_keys($after), fn (string $key) => $model->getOriginal($key));
            $model->writeAudit('updated', ['before' => $before, 'after' => $after]);
        });

        static::deleted(static function (Model $model): void {
            /** @var Model&self $model */
            $soft = in_array(SoftDeletes::class, class_uses_recursive($model), true) && ! $model->isForceDeleting();
            $before = $model->auditValues(array_keys($model->getAttributes()), fn (string $key) => $model->getAttribute($key));
            $model->writeAudit($soft ? 'removed' : 'deleted', $soft || $before === [] ? [] : ['before' => $before]);
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(static function (Model $model): void {
                /** @var Model&self $model */
                $model->writeAudit('restored', []);
            });
        }
    }

    /** @param array<string, mixed> $changes */
    public function writeAudit(string $event, array $changes): void
    {
        app(AuditLogger::class)->record(AuditLogger::typeOf($this).'.'.$event, $this, $changes);
    }

    /**
     * Os valores das colunas que entram na auditoria, já com o nome do registro ligado no lugar do número.
     *
     * @param  list<string>  $keys
     * @param  callable(string): mixed  $value
     * @return array<string, mixed>
     */
    public function auditValues(array $keys, callable $value): array
    {
        $ignored = ['id', 'created_at', 'updated_at', 'remember_token', 'last_login_at',
            ...(property_exists($this, 'auditIgnored') ? $this->auditIgnored : [])];
        $relations = property_exists($this, 'auditRelations') ? $this->auditRelations : [];

        $values = [];
        foreach ($keys as $key) {
            if (in_array($key, $ignored, true) || AuditLogger::sensitive($key)) {
                continue;
            }
            $current = $value($key);
            // O model pode traduzir um valor (ex.: o código da cidade vira o nome, por uma porta de outro módulo).
            if (method_exists($this, 'auditValue')) {
                $current = $this->auditValue($key, $current);
            }
            if (isset($relations[$key]) && $current !== null) {
                $related = $relations[$key]::query()->find($current);
                $current = $related === null ? '#'.$current : (AuditLogger::labelOf($related) ?? '#'.$current);
            }
            $values[$key] = $current;
        }

        return $values;
    }
}

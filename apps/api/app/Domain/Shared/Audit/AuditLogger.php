<?php

declare(strict_types=1);

namespace App\Domain\Shared\Audit;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * Porta única da auditoria (ADR-022; base: seadv2). Grava quem (pessoa ou sistema), de onde (origem, IP, navegador),
 * o quê (ação + registro com nome) e antes → depois.
 * - Chaves sensíveis (senha, segredo, token...) viram "[oculto]"; textos longos são encurtados.
 * - Falha na auditoria não derruba a ação: vai para o log.
 *
 *   app(AuditLogger::class)->record('auth.login', $user, metadata: ['device' => 'Chrome no macOS'], actor: $user);
 *
 * Criar, alterar e apagar um model já é gravado pelo trait `Audited`. Use o logger direto para o que tem sentido
 * próprio (login, troca de senha, exportação...). Nome da ação: "<assunto>.<o_que>", rótulo em config/audit.php.
 */
final class AuditLogger
{
    private const array SENSITIVE = ['password', 'secret', 'token', 'api_key', 'apikey', 'credential', 'recovery_codes'];

    private const int MAX_TEXT = 1000;

    /**
     * @param  array<string, mixed>  $changes  ['before' => [...], 'after' => [...]]
     * @param  array<string, mixed>  $metadata
     * @param  Authenticatable|false|null  $actor  null = quem está logado; false = o sistema (ninguém logado)
     */
    public function record(string $action, ?Model $resource = null, array $changes = [], array $metadata = [], Authenticatable|false|null $actor = null): ?AuditEvent
    {
        try {
            $actor = $actor === false ? null : ($actor ?? self::loggedIn());
            // Requisição HTTP de verdade (com rota); comando e job não têm.
            $request = app()->bound('request') && request()->route() !== null ? request() : null;

            return AuditEvent::query()->create([
                'occurred_at' => Carbon::now(),
                // "user" (equipe), "portal_user" (cliente do portal) ou "system".
                'actor_type' => $actor === null ? 'system' : (method_exists($actor, 'accountType') ? $actor->accountType() : 'user'),
                'actor_id' => $actor?->getAuthIdentifier(),
                'actor_name' => $actor === null ? null : Str::limit((string) ($actor->name ?? ''), 250),
                'action' => $action,
                'resource_type' => $resource === null ? null : self::typeOf($resource),
                'resource_id' => $resource === null ? null : (string) $resource->getKey(),
                'resource_label' => $resource === null ? null : self::labelOf($resource),
                'changes' => $changes === [] ? null : $this->clean($changes),
                'metadata' => $metadata === [] ? null : $this->clean($metadata),
                'origin' => $request !== null ? 'web' : (self::inQueue() ? 'fila' : 'comando'),
                'ip' => $request?->ip(),
                'user_agent' => $request === null ? null : mb_substr((string) $request->userAgent(), 0, 300),
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** O tipo do registro na auditoria: o alias do morphMap ("user") ou o nome da tabela no singular ("contact"). */
    public static function typeOf(Model $model): string
    {
        $morph = $model->getMorphClass();

        return str_contains($morph, '\\') ? Str::singular($model->getTable()) : $morph;
    }

    public static function labelOf(Model $model): ?string
    {
        if (method_exists($model, 'auditLabel')) {
            return $model->auditLabel();
        }
        foreach (['name', 'title', 'subject', 'label', 'email'] as $key) {
            $value = $model->getAttribute($key);
            if (is_string($value) && $value !== '') {
                return Str::limit($value, 250);
            }
        }

        return null;
    }

    public static function sensitive(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SENSITIVE as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && self::sensitive($key)) {
                $data[$key] = '[oculto]';
            } elseif (is_array($value)) {
                $data[$key] = $this->clean($value);
            } elseif ($value instanceof BackedEnum) {
                $data[$key] = $value->value;
            } elseif ($value instanceof DateTimeInterface) {
                $data[$key] = Carbon::instance($value)->toIso8601String();
            } elseif (is_string($value) && mb_strlen($value) > self::MAX_TEXT) {
                $data[$key] = mb_substr($value, 0, self::MAX_TEXT).'… ['.mb_strlen($value).' caracteres]';
            }
        }

        return $data;
    }

    /** Quem está logado, em qualquer guard (equipe, portal). */
    private static function loggedIn(): ?Authenticatable
    {
        foreach (array_keys((array) config('auth.guards')) as $guard) {
            $user = Auth::guard($guard)->user();
            if ($user !== null) {
                return $user;
            }
        }

        return null;
    }

    private static function inQueue(): bool
    {
        return in_array($_SERVER['argv'][1] ?? '', ['queue:work', 'horizon:work', 'queue:listen'], true);
    }
}

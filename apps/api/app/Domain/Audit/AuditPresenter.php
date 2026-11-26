<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use App\Domain\Shared\Audit\AuditEvent;
use Illuminate\Support\Carbon;

/**
 * Traduz um evento da auditoria para a tela, com os rótulos de config/audit.php: "Usuário: alteração", "Entrou",
 * "Perfil", "Sim/Não", datas no fuso da instalação. Lista (as permissões de um perfil) aparece como o que saiu (antes)
 * e o que entrou (depois), não a lista inteira.
 */
final class AuditPresenter
{
    public function action(string $action): string
    {
        $known = self::label('actions', $action);
        if (is_string($known)) {
            return $known;
        }
        [$type, $event] = array_pad(explode('.', $action, 2), 2, '');

        return $this->type($type).': '.(self::label('events', $event) ?? $event);
    }

    public function type(?string $type): string
    {
        return $type === null ? '' : self::label('types', $type) ?? $type;
    }

    public function field(string $key): string
    {
        return self::label('fields', $key) ?? str_replace('_', ' ', $key);
    }

    public function actor(AuditEvent $event): string
    {
        $name = $event->actor_name ?? '#'.$event->actor_id;

        return match ($event->actor_type) {
            'system' => 'Sistema',
            'user' => $name,
            default => $name.' ('.mb_strtolower($this->type($event->actor_type)).')',
        };
    }

    public function origin(AuditEvent $event): string
    {
        return match ($event->origin) {
            'web' => 'Sistema web',
            'comando' => 'Comando no servidor',
            'fila' => 'Tarefa em segundo plano',
            default => $event->origin,
        };
    }

    /**
     * Antes → depois, campo a campo.
     *
     * @return list<array{field: string, before: string, after: string}>
     */
    public function changes(AuditEvent $event): array
    {
        $before = (array) ($event->changes['before'] ?? []);
        $after = (array) ($event->changes['after'] ?? []);
        $rows = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if (is_array($old) && is_array($new) && array_is_list($old) && array_is_list($new)) {
                [$old, $new] = [array_values(array_diff($old, $new)), array_values(array_diff($new, $old))];
            }
            $rows[] = [
                'field' => $this->field((string) $key),
                'before' => array_key_exists($key, $before) ? $this->value($old) : '—',
                'after' => array_key_exists($key, $after) ? $this->value($new) : '—',
            ];
        }

        return $rows;
    }

    /**
     * Os detalhes extras (aparelho, motivo, quantidade...).
     *
     * @return list<array{label: string, value: string}>
     */
    public function details(AuditEvent $event): array
    {
        $rows = [];
        foreach ((array) ($event->metadata ?? []) as $key => $value) {
            $named = is_string($value) ? self::label('values', $value) : null;
            $rows[] = ['label' => $this->field((string) $key), 'value' => is_string($named) ? $named : $this->value($value)];
        }

        return $rows;
    }

    /**
     * Um evento para o histórico na ficha de um registro.
     *
     * @return array<string, mixed>
     */
    public function entry(AuditEvent $event): array
    {
        return [
            'id' => $event->id,
            'when' => $event->occurred_at->toIso8601String(),
            'actor' => $this->actor($event),
            'action' => $this->action($event->action),
            'changes' => $this->changes($event),
            'details' => $this->details($event),
        ];
    }

    public function value(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => '—',
            is_bool($value) => $value ? 'Sim' : 'Não',
            is_array($value) && array_is_list($value) => implode(', ', array_map(fn ($one) => $this->value($one), $value)),
            is_array($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
            is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $value) === 1 => Carbon::parse($value)->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i'),
            default => (string) $value,
        };
    }

    /** Rótulo de config/audit.php. Lido pela chave inteira: "auth.login" tem ponto e não é um nível da config. */
    private static function label(string $group, string $key): ?string
    {
        $value = ((array) config('audit.'.$group, []))[$key] ?? null;

        return is_string($value) ? $value : null;
    }
}

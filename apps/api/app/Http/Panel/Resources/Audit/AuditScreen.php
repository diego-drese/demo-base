<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Audit;

use App\Domain\Audit\AuditPresenter;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use App\Support\Time\LocalTime;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Auditoria (ADR-010/019/022): quem fez o quê, quando, de onde, antes → depois. Só leitura e só para super
 * administrador. A ficha de cada registro auditado tem o Histórico, que abre esta tela filtrada (tipo + registro).
 *
 * @extends resource<AuditEvent>
 */
final class AuditScreen extends Resource
{
    public function __construct(private readonly AuditPresenter $presenter) {}

    public static function key(): string
    {
        return 'auditoria';
    }

    public static function path(): string
    {
        return '/plataforma/auditoria';
    }

    public static function label(): string
    {
        return 'Auditoria';
    }

    public static function icon(): string
    {
        return 'shield';
    }

    public static function menuGroup(): string
    {
        return 'Segurança';
    }

    public static function group(): string
    {
        return 'Sistema';
    }

    public function permission(): string
    {
        return 'system.panel';
    }

    public function query(User $user): Builder
    {
        return AuditEvent::query();
    }

    public function columns(): array
    {
        return [
            'occurred_at' => ['Quando', 'datetime'],
            'actor' => 'Quem',
            'action' => ['O quê', 'strong'],
            'resource' => 'Registro',
            'origin' => ['De onde', 'muted'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'occurred_at' => self::dateTime($record->occurred_at),
            'actor' => $this->presenter->actor($record),
            'action' => $this->presenter->action($record->action),
            'resource' => $record->resource_type === null ? '—' : [
                'text' => $record->resource_label ?? '#'.$record->resource_id,
                'sub' => $this->presenter->type($record->resource_type).' nº '.$record->resource_id,
            ],
            'origin' => $record->ip ?? $this->presenter->origin($record),
        ];
    }

    public function title(Model $record): string
    {
        return $this->presenter->action($record->action);
    }

    public function subtitle(Model $record): ?string
    {
        return $this->presenter->actor($record).' · '.app(LocalTime::class)->format($record->occurred_at, 'd/m/Y H:i:s');
    }

    public function situations(): array
    {
        return [
            'todos' => ['Tudo', static fn (Builder $query) => $query],
            'acessos' => ['Acessos', static fn (Builder $query) => $query->where('action', 'like', 'auth.%')],
            'alteracoes' => ['Alterações', static fn (Builder $query) => $query->where('action', 'not like', 'auth.%')],
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select2('pessoa', 'Quem', 'users', static fn (Builder $query, string $id) => $query->where('actor_type', 'user')->where('actor_id', $id)),
            Filter::select('acao', 'O quê', $this->actionOptions(), static fn (Builder $query, string $action) => $query->where('action', $action)),
            Filter::dateRange('periodo', 'Quando', 'occurred_at'),
            // Pela URL, vindos do Histórico de um registro.
            Filter::hidden('tipo', static fn (Builder $query, string $type) => $query->where('resource_type', $type)),
            Filter::hidden('registro', static fn (Builder $query, string $id) => $query->where('resource_id', $id)),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('actor_name', 'like', "%{$term}%")
            ->orWhere('resource_label', 'like', "%{$term}%")
            ->orWhere('ip', 'like', "{$term}%"));
    }

    public function sortable(): array
    {
        return ['occurred_at' => 'occurred_at'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function detail(Model $record, User $user): array
    {
        $sections = [[
            'title' => 'Quem e de onde',
            'items' => [
                self::item('Quem', $this->presenter->actor($record)),
                self::item('Quando', self::dateTime($record->occurred_at), 'datetime'),
                self::item('Origem', $this->presenter->origin($record)),
                self::item('IP', $record->ip),
                self::item('Navegador', $record->user_agent),
            ],
        ]];

        if ($record->resource_type !== null) {
            $sections[] = ['title' => 'Registro', 'items' => [
                self::item('Tipo', $this->presenter->type($record->resource_type)),
                self::item('Nome', $record->resource_label),
                self::item('Número', $record->resource_id),
            ]];
        }

        $changes = $this->presenter->changes($record);
        if ($changes !== []) {
            $sections[] = [
                'title' => 'O que mudou',
                'description' => 'Numa lista (como as permissões), "antes" é o que saiu e "depois" o que entrou.',
                'table' => [
                    'columns' => ['field' => 'Campo', 'before' => ['Antes', 'muted'], 'after' => ['Depois', 'strong']],
                    'rows' => $changes,
                ],
            ];
        }

        $details = $this->presenter->details($record);
        if ($details !== []) {
            $sections[] = ['title' => 'Detalhes', 'items' => array_map(static fn (array $one) => self::item($one['label'], $one['value']), $details)];
        }

        return $sections;
    }

    /**
     * As ações que já aconteceram, com o rótulo.
     *
     * @return array<string, string>
     */
    private function actionOptions(): array
    {
        $options = [];
        foreach (AuditEvent::query()->distinct()->orderBy('action')->pluck('action') as $action) {
            $options[(string) $action] = $this->presenter->action((string) $action);
        }
        asort($options);

        return $options;
    }
}

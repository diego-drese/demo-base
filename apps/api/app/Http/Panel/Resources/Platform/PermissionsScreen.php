<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Platform;

use App\Domain\Identity\Actions\CustomizePermission;
use App\Domain\Identity\Actions\PurgeOrphanPermission;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Field;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use App\Http\Panel\Resources\Platform\Actions\ResetToCode;
use App\Support\Time\LocalTime;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Permissões (ADR-010/031), na área da plataforma. Vêm do código (rotas, telas, módulos, config/permissions.php) e o
 * `permissions:sync` mantém o catálogo. Aqui se troca o rótulo e o grupo como aparecem em Perfis; o nome técnico não
 * muda. Órfã = sumiu do código; "Apagar de vez" a tira também dos perfis.
 *
 * @extends resource<Permission>
 */
final class PermissionsScreen extends Resource
{
    public static function key(): string
    {
        return 'permissoes';
    }

    public static function path(): string
    {
        return '/plataforma/permissoes';
    }

    public static function label(): string
    {
        return 'Permissões';
    }

    public static function icon(): string
    {
        return 'key';
    }

    public static function menuGroup(): string
    {
        return 'Menus e permissões';
    }

    public static function menuOrder(): int
    {
        return 20;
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
        return Permission::query();
    }

    public function columns(): array
    {
        return [
            'label' => ['Permissão', 'strong'],
            'group' => 'Grupo',
            'source' => ['Origem', 'muted'],
            'roles' => ['Perfis', 'muted', 'right'],
            'status' => ['Situação', 'badge'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'label' => ['text' => $record->effectiveLabel(), 'sub' => $record->name],
            'group' => $record->effectiveGroup(),
            'source' => $record->source ?? '—',
            'roles' => Role::query()->whereJsonContains('permissions', $record->name)->count(),
            'status' => match (true) {
                $record->orphaned_at !== null => self::badge('Órfã', 'danger'),
                $record->custom_label !== null || $record->custom_group !== null => self::badge('Alterada', 'info'),
                default => self::badge('Do código'),
            },
        ];
    }

    public function title(Model $record): string
    {
        return $record->effectiveLabel();
    }

    public function subtitle(Model $record): ?string
    {
        return $record->name.' · '.$record->effectiveGroup();
    }

    public function situations(): array
    {
        return [
            'ativas' => ['Ativas', static fn (Builder $query) => $query->whereNull('orphaned_at')],
            'alteradas' => ['Alteradas', static fn (Builder $query) => $query->whereNull('orphaned_at')->where(fn (Builder $inner) => $inner->whereNotNull('custom_label')->orWhereNotNull('custom_group'))],
            'orfas' => ['Órfãs', static fn (Builder $query) => $query->whereNotNull('orphaned_at')],
        ];
    }

    /** Filtrar pela origem: de onde o código declara a permissão. */
    public function filters(): array
    {
        return [
            Filter::select('origem', 'Origem', ['Rota' => 'Rota', 'Tela' => 'Tela', 'Módulo' => 'Módulo (sem rota)', 'config' => 'config/permissions.php'],
                static fn (Builder $query, string $kind) => $query->where('source', 'like', "%{$kind}%")),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('label', 'like', "%{$term}%")->orWhere('custom_label', 'like', "%{$term}%"));
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderByRaw('coalesce(custom_group, `group`)')->orderByRaw('coalesce(custom_label, label)');
    }

    public function detail(Model $record, User $user): array
    {
        $roles = Role::query()->whereJsonContains('permissions', $record->name)->orderBy('name')->pluck('name')->all();

        return [
            ['title' => 'Permissão', 'items' => [
                self::item('Nome técnico', $record->name, copy: true),
                self::item('Origem (onde o código declara)', $record->source === null ? null : str_replace(' · ', "\n", $record->source), 'multiline'),
                self::item('Perfis que têm', $roles === [] ? 'Nenhum (o Administrador pode tudo)' : implode(', ', $roles)),
                self::item('Situação', $record->orphaned_at === null ? 'Ativa' : 'Órfã desde '.app(LocalTime::class)->format($record->orphaned_at, 'd/m/Y').': sumiu do código'),
            ]],
            [
                'title' => 'Código e troca',
                'description' => 'O código manda no padrão. A troca feita aqui fica por cima ("—" = vale o código).',
                'table' => ['columns' => ['field' => 'Campo', 'code' => 'Do código', 'screen' => ['Trocado aqui', 'strong']], 'rows' => [
                    ['field' => 'Rótulo', 'code' => $record->label, 'screen' => $record->custom_label ?? '—'],
                    ['field' => 'Grupo', 'code' => $record->group, 'screen' => $record->custom_group ?? '—'],
                ]],
            ],
        ];
    }

    public function actions(): array
    {
        return [new ResetToCode];
    }

    public function creatable(User $user): bool
    {
        return false;
    }

    public function editable(User $user, Model $record): bool
    {
        return $record->orphaned_at === null;
    }

    public function form(User $user, ?Model $record): array
    {
        return [
            Field::text('label', 'Rótulo em Perfis', 255)->required()->width('half'),
            Field::text('group', 'Grupo em Perfis', 64)->required()->width('half'),
        ];
    }

    public function formValues(User $user, Model $record): array
    {
        return ['label' => $record->effectiveLabel(), 'group' => $record->effectiveGroup()];
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(CustomizePermission::class)(Permission::query()->findOrFail($record->getKey()), $data['label'] ?? null, $data['group'] ?? null);
    }

    /** "Excluir" aqui é apagar de vez uma órfã (sai também dos perfis). */
    public function deletable(User $user, Model $record): bool
    {
        return $record->orphaned_at !== null;
    }

    public function delete(User $user, Model $record): void
    {
        app(PurgeOrphanPermission::class)(Permission::query()->findOrFail($record->getKey()));
    }
}

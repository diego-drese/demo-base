<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity;

use App\Domain\Identity\Actions\DeleteRole;
use App\Domain\Identity\Actions\SaveRole;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Field;
use App\Http\Panel\Resource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Perfis (oka6: Profiles + Resources): um nome e as permissões que ele concede, marcadas em grupos. O catálogo vem
 * sozinho das rotas e das telas (permissions:sync). O Administrador é de sistema: pode tudo, não se edita nem se apaga.
 * As regras estão nas Actions de app/Domain/Identity (SaveRole, DeleteRole).
 *
 * @extends resource<Role>
 */
final class RolesScreen extends Resource
{
    public static function key(): string
    {
        return 'perfis';
    }

    public static function path(): string
    {
        return '/administracao/perfis';
    }

    public static function label(): string
    {
        return 'Perfis';
    }

    public static function icon(): string
    {
        return 'key';
    }

    public static function menuOrder(): int
    {
        return 20;
    }

    public static function group(): string
    {
        return 'Administração';
    }

    public function permission(): string
    {
        return 'roles.view';
    }

    public function managePermission(): ?string
    {
        return 'roles.manage';
    }

    public function query(User $user): Builder
    {
        return Role::query()->withCount('users');
    }

    public function columns(): array
    {
        return [
            'name' => ['Perfil', 'strong'],
            'permissions' => 'Permissões',
            'users_count' => 'Pessoas',
            'mfa' => ['MFA', 'badge'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'name' => ['text' => $record->name, 'sub' => $record->is_system ? 'Perfil de sistema' : null],
            'permissions' => $record->isAdministrator() ? 'Todas' : count($record->permissions ?? []),
            'users_count' => ['text' => $record->users_count, 'to' => UsersScreen::path().'?situacao=todos&perfil='.$record->id],
            'mfa' => $record->requires_mfa ? self::badge('Exige MFA', 'info') : null,
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function subtitle(Model $record): ?string
    {
        return $record->is_system ? 'Perfil de sistema: pode tudo. Não se edita nem se apaga.' : null;
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', "%{$term}%");
    }

    public function sortable(): array
    {
        return ['name' => 'name'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderByDesc('is_system')->orderBy('name');
    }

    public function detail(Model $record, User $user): array
    {
        $sections = [[
            'title' => 'Resumo',
            'items' => [
                self::item('Pessoas com este perfil', $record->users_count, to: UsersScreen::path().'?situacao=todos&perfil='.$record->id),
                self::item('Exige MFA', $record->requires_mfa ? 'Sim' : 'Não'),
            ],
        ]];

        if ($record->isAdministrator()) {
            return $sections;
        }

        $granted = $record->permissions ?? [];
        foreach (self::catalog() as $group => $permissions) {
            $sections[] = [
                'title' => $group,
                'items' => array_map(static fn ($name, $label) => self::item($label, in_array($name, $granted, true) ? 'Sim' : 'Não'), array_keys($permissions), $permissions),
            ];
        }

        return $sections;
    }

    public function form(User $user, ?Model $record): array
    {
        return [
            Field::text('name', 'Nome do perfil')->required(),
            Field::boolean('requires_mfa', 'Exige MFA')->help('Quem tem este perfil precisa usar o código do celular para entrar.'),
            Field::checkboxGroups('permissions', 'Permissões', self::catalog())->help('Marque o que quem tem este perfil pode ver e fazer. Permissão nova aparece aqui sozinha.'),
        ];
    }

    public function formValues(User $user, Model $record): array
    {
        return ['name' => $record->name, 'requires_mfa' => $record->requires_mfa, 'permissions' => $record->permissions ?? []];
    }

    public function editable(User $user, Model $record): bool
    {
        return ! $record->is_system;
    }

    public function create(User $user, array $data): Model
    {
        return app(SaveRole::class)($user, null, $data);
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(SaveRole::class)($user, $record, $data);
    }

    public function deletable(User $user, Model $record): bool
    {
        return ! $record->is_system && $record->users_count === 0;
    }

    public function delete(User $user, Model $record): void
    {
        app(DeleteRole::class)($user, $record);
    }

    /**
     * O catálogo atual, por grupo: grupo => [permissão => rótulo].
     *
     * @return array<string, array<string, string>>
     */
    private static function catalog(): array
    {
        $catalog = [];
        foreach (Permission::query()->current()->get()->sortBy(fn (Permission $permission) => $permission->effectiveGroup().' '.$permission->effectiveLabel()) as $permission) {
            $catalog[$permission->effectiveGroup()][$permission->name] = $permission->effectiveLabel();
        }

        return $catalog;
    }
}

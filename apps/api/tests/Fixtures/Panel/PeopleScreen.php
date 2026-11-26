<?php

declare(strict_types=1);

namespace Tests\Fixtures\Panel;

use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Field;
use App\Http\Panel\Filter;
use App\Http\Panel\Outcome;
use App\Http\Panel\Resource;
use DomainException;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Tela de teste sobre a tabela users: usa tudo o que um Resource oferece (situações, filtros, busca, ordem, cadastro,
 * exclusão condicional e uma ação em lote que o domínio pode recusar).
 *
 * @extends resource<User>
 */
final class PeopleScreen extends Resource
{
    public static function key(): string
    {
        return 'pessoas';
    }

    public static function path(): string
    {
        return '/pessoas';
    }

    public static function label(): string
    {
        return 'Pessoas';
    }

    public function permission(): string
    {
        return 'people.view';
    }

    public function managePermission(): ?string
    {
        return 'people.manage';
    }

    public function query(User $user): Builder
    {
        return User::query();
    }

    public function columns(): array
    {
        return ['name' => ['Nome', 'strong'], 'email' => 'E-mail', 'created_at' => ['Cadastro', 'date']];
    }

    public function row(Model $record): array
    {
        return ['name' => $record->name, 'email' => $record->email, 'created_at' => self::date($record->created_at)];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function situations(): array
    {
        return [
            'todas' => ['Todas', static fn (Builder $query) => $query],
            'empresa' => ['Da empresa', static fn (Builder $query) => $query->where('email', 'like', '%@empresa.com')],
        ];
    }

    public function filters(): array
    {
        return [
            Filter::dateRange('cadastro', 'Cadastro', 'created_at'),
            Filter::select2('pessoa', 'Pessoa', 'people', static fn (Builder $query, string $id) => $query->whereKey($id)),
            Filter::hidden('dominio', static fn (Builder $query, string $domain) => $query->where('email', 'like', '%@'.$domain)),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', '%'.$term.'%');
    }

    public function sortable(): array
    {
        return ['name' => 'name'];
    }

    public function detail(Model $record, User $user): array
    {
        return [['title' => 'Dados', 'items' => [self::item('E-mail', $record->email, copy: true)]]];
    }

    public function form(User $user, ?Model $record): array
    {
        return [
            Field::text('name', 'Nome')->required(),
            Field::email('email', 'E-mail')->required(),
            Field::select2('manager_id', 'Responsável', 'people')->dependsOn('manager_domain', 'domains'),
            Field::text('manager_domain', 'Domínio do responsável'),
        ];
    }

    public function create(User $user, array $data): Model
    {
        return User::query()->create(['name' => $data['name'], 'email' => $data['email'], 'password' => 'x-'.bin2hex(random_bytes(8))]);
    }

    public function update(User $user, Model $record, array $data): void
    {
        $record->update(['name' => $data['name'], 'email' => $data['email']]);
    }

    public function deletable(User $user, Model $record): bool
    {
        return ! str_starts_with($record->email, 'protegido@');
    }

    public function actions(): array
    {
        return [new class extends Action
        {
            public bool $bulk = true;

            public function key(): string
            {
                return 'renomear';
            }

            public function label(): string
            {
                return 'Renomear';
            }

            public function fields(User $user, ?Model $record): array
            {
                return [Field::text('name', 'Nome novo')->required()];
            }

            public function run(User $user, Collection $records, array $data): Outcome
            {
                if ($data['name'] === 'proibido') {
                    throw new DomainException('Esse nome não pode.');
                }
                $records->each(fn (Model $record) => $record->update(['name' => $data['name']]));

                return Outcome::done('Renomeadas.');
            }
        }];
    }
}

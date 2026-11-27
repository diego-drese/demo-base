<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity;

use App\Domain\Identity\Actions\SavePortalUser;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Api\V1\Identity\AvatarController;
use App\Http\Panel\Field;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use App\Http\Panel\Resources\Identity\Actions\ResendAccess;
use App\Http\Panel\Resources\Identity\Actions\ResetMfa;
use App\Http\Panel\Resources\Identity\Actions\RevokeSessions;
use App\Http\Panel\Resources\Identity\Actions\SetActive;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Clientes do portal (ADR-007/025; oka6: a lista de clientes): a equipe cadastra, bloqueia e destrava quem entra no
 * portal. Não há cadastro público: o cliente nasce aqui e recebe o link de primeiro acesso.
 * As regras estão em app/Domain/Identity/Actions (SavePortalUser, SetUsersActive).
 *
 * @extends resource<PortalUser>
 */
final class PortalUsersScreen extends Resource
{
    public static function key(): string
    {
        return 'clientes-portal';
    }

    public static function path(): string
    {
        return '/administracao/clientes-do-portal';
    }

    public static function label(): string
    {
        return 'Clientes do portal';
    }

    public static function icon(): string
    {
        return 'users';
    }

    public static function menuOrder(): int
    {
        return 30;
    }

    public static function group(): string
    {
        return 'Administração';
    }

    public function permission(): string
    {
        return 'portal_users.view';
    }

    public function managePermission(): ?string
    {
        return 'portal_users.manage';
    }

    public function query(User $user): Builder
    {
        return PortalUser::query();
    }

    public function columns(): array
    {
        return [
            'name' => ['Nome', 'strong'],
            'phone' => 'Telefone',
            'status' => ['Situação', 'badge'],
            'last_login_at' => ['Último acesso', 'datetime'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'name' => ['text' => $record->name, 'sub' => $record->email],
            'phone' => $record->phone ?? '—',
            'status' => $this->status($record),
            'last_login_at' => self::dateTime($record->last_login_at),
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function subtitle(Model $record): ?string
    {
        return $record->email;
    }

    public function situations(): array
    {
        return [
            'ativos' => ['Ativos', static fn (Builder $query) => $query->where('active', true)],
            'primeiro-acesso' => ['Aguardando 1º acesso', static fn (Builder $query) => $query->where('active', true)->whereNull('password')->whereNull('google_id')],
            'inativos' => ['Bloqueados', static fn (Builder $query) => $query->where('active', false)],
            'todos' => ['Todos', static fn (Builder $query) => $query],
        ];
    }

    public function filters(): array
    {
        return [Filter::dateRange('acesso', 'Último acesso', 'last_login_at'), Filter::dateRange('cadastro', 'Cadastrado em', 'created_at')];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $term).'%'));
    }

    public function sortable(): array
    {
        return ['name' => 'name', 'last_login_at' => 'last_login_at'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderBy('name');
    }

    public function detail(Model $record, User $user): array
    {
        return [[
            'title' => 'Dados',
            'items' => [
                self::item('Foto', AvatarController::portalUserUrl($record), 'image'),
                self::item('E-mail', $record->email, copy: true),
                self::item('Telefone', $record->phone),
                self::item('Situação', $this->status($record)['text']),
                self::item('Verificação em duas etapas', app(Mfa::class)->enabled($record) ? 'Ligada' : 'Desligada'),
                self::item('Conta do Google ligada', $record->google_id !== null ? 'Sim' : 'Não'),
                self::item('Último acesso', self::dateTime($record->last_login_at), 'datetime'),
                self::item('Cadastrado em', self::dateTime($record->created_at), 'datetime'),
            ],
        ]];
    }

    public function form(User $user, ?Model $record): array
    {
        return array_values(array_filter([
            Field::text('name', 'Nome')->required(),
            Field::email('email', 'E-mail')->required()->help($record === null ? 'O link de primeiro acesso ao portal vai para este e-mail.' : null),
            Field::masked('phone', 'Telefone', 'phone'),
            $record === null ? null : Field::boolean('active', 'Ativo')->help('Bloqueado não entra mais no portal e sai na próxima ação. Nada é apagado.'),
        ]));
    }

    public function create(User $user, array $data): Model
    {
        return app(SavePortalUser::class)(null, $data);
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(SavePortalUser::class)($record, $data);
    }

    public function actions(): array
    {
        return [
            new ResendAccess('portal_users.manage'),
            new RevokeSessions('portal_users.manage'),
            new SetActive(false, 'portal_users.manage'),
            new SetActive(true, 'portal_users.manage'),
            new ResetMfa('portal_users.manage'),
        ];
    }

    /** @return array{text: string, tone: string} */
    private function status(PortalUser $user): array
    {
        return match (true) {
            ! $user->active => self::badge('Bloqueado', 'danger'),
            ! $user->hasPassword() && $user->google_id === null => self::badge('Aguardando 1º acesso', 'warning'),
            default => self::badge('Ativo', 'success'),
        };
    }
}
